<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model;

use Magento\Directory\Helper\Data as DirectoryHelper;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;

/**
 * Module settings, read per call in the given store scope.
 */
class Config
{
    public const XML_PATH_ACTIVE = 'carriers/novaposhta/active';
    public const XML_PATH_API_KEY = 'carriers/novaposhta/api_key';
    public const XML_PATH_SENDER_CITY = 'carriers/novaposhta/city_sender';
    public const XML_PATH_DEFAULT_WEIGHT = 'carriers/novaposhta/default_weight';
    public const XML_PATH_SHOW_DELIVERY_DATE = 'carriers/novaposhta/show_delivery_date';
    public const XML_PATH_LANGUAGE = 'carriers/novaposhta/lang';
    public const XML_PATH_DIMENSION_ATTRIBUTE = 'carriers/novaposhta/dimension_%s_attribute';
    public const XML_PATH_FAST_CITIES = 'carriers/novaposhta/city_fast';
    public const SENDER_TYPE_WAREHOUSE = 'warehouse';
    public const SENDER_TYPE_DOORS = 'doors';
    private const XML_PATH_SENDER = 'carriers/novaposhta/%s';
    private const DEFAULT_CUTOFF_HOUR = 16;
    // encrypted values start with "<key version>:<cipher version>:"
    public const ENCRYPTED_PATTERN = '/^\d+:\d+:/';
    public const LANGUAGE_UA = 'ua';
    public const LANGUAGE_RU = 'ru';
    public const DIMENSIONS = ['width', 'height', 'length'];

    private const XML_PATH_AMOUNT = 'carriers/novaposhta/%s_%s';
    private const XML_PATH_LOCALE = 'general/locale/code';
    // Nova Poshta does not accept a zero weight
    private const FALLBACK_WEIGHT = 1.0;

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly EncryptorInterface $encryptor,
        private readonly StoreManagerInterface $storeManager,
    ) {
    }

    /**
     * Whether the carrier is enabled.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isActive(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ACTIVE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Decrypted API key, or null when not set.
     *
     * @param int|null $storeId
     * @return string|null
     */
    public function getApiKey(?int $storeId = null): ?string
    {
        return $this->decrypt(
            $this->scopeConfig->getValue(self::XML_PATH_API_KEY, ScopeInterface::SCOPE_STORE, $storeId)
        );
    }

    /**
     * Key for jobs without a store: the default scope first, then the first store that has one.
     *
     * @return string|null
     */
    public function getImportApiKey(): ?string
    {
        $apiKey = $this->decrypt($this->scopeConfig->getValue(self::XML_PATH_API_KEY));
        if ($apiKey !== null) {
            return $apiKey;
        }
        foreach ($this->storeManager->getStores() as $store) {
            $apiKey = $this->getApiKey((int)$store->getId());
            if ($apiKey !== null) {
                return $apiKey;
            }
        }

        return null;
    }

    /**
     * Ref of the city parcels are sent from; without it rates are not calculated.
     *
     * @param int|null $storeId
     * @return string|null
     */
    public function getSenderCityRef(?int $storeId = null): ?string
    {
        $ref = trim((string)$this->scopeConfig->getValue(
            self::XML_PATH_SENDER_CITY,
            ScopeInterface::SCOPE_STORE,
            $storeId
        ));

        return $ref === '' ? null : $ref;
    }

    /**
     * Null when not set; 0 means free.
     *
     * @param DeliveryMethod $method
     * @param int|null $storeId
     * @return float|null
     */
    public function getFixedPrice(DeliveryMethod $method, ?int $storeId = null): ?float
    {
        return $this->getAmount('price_fix', $method, $storeId);
    }

    /**
     * Goods total from which the method is free; null when not set.
     *
     * @param DeliveryMethod $method
     * @param int|null $storeId
     * @return float|null
     */
    public function getFreeShippingThreshold(DeliveryMethod $method, ?int $storeId = null): ?float
    {
        return $this->getAmount('amount_free', $method, $storeId);
    }

    /**
     * Price when the Nova Poshta tariff cannot be obtained; null hides the method then.
     *
     * @param DeliveryMethod $method
     * @param int|null $storeId
     * @return float|null
     */
    public function getFallbackPrice(DeliveryMethod $method, ?int $storeId = null): ?float
    {
        return $this->getAmount('price_fallback', $method, $storeId);
    }

    /**
     * Kg, used when the products have no weight.
     *
     * @param int|null $storeId
     * @return float
     */
    public function getDefaultWeight(?int $storeId = null): float
    {
        $weight = $this->scopeConfig->getValue(self::XML_PATH_DEFAULT_WEIGHT, ScopeInterface::SCOPE_STORE, $storeId);

        return is_numeric($weight) && (float)$weight > 0 ? (float)$weight : self::FALLBACK_WEIGHT;
    }

    /**
     * "kgs" or "lbs", the unit of product weights.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getWeightUnit(?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            DirectoryHelper::XML_PATH_WEIGHT_UNIT,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Product attributes holding the box size in cm, only the configured ones.
     *
     * @return array<string, string> dimension (width, height, length) => attribute code
     */
    public function getDimensionAttributes(): array
    {
        $attributes = [];
        foreach (self::DIMENSIONS as $dimension) {
            $code = trim((string)$this->scopeConfig->getValue(sprintf(self::XML_PATH_DIMENSION_ATTRIBUTE, $dimension)));
            if ($code !== '') {
                $attributes[$dimension] = $code;
            }
        }

        return $attributes;
    }

    /**
     * City Refs for the quick-pick buttons, in the order chosen in the admin.
     *
     * @param int|null $storeId
     * @return list<string>
     */
    public function getFastCityRefs(?int $storeId = null): array
    {
        $value = (string)$this->scopeConfig->getValue(
            self::XML_PATH_FAST_CITIES,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        $refs = array_map('trim', explode(',', $value));

        return array_values(array_filter($refs, static fn (string $ref): bool => $ref !== ''));
    }

    /**
     * Whether the estimated delivery date is shown at checkout.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isDeliveryDateShown(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_SHOW_DELIVERY_DATE, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Language of city and point names: the explicit setting, otherwise by the store locale.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getNameLanguage(?int $storeId = null): string
    {
        $language = (string)$this->scopeConfig->getValue(
            self::XML_PATH_LANGUAGE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
        if ($language === self::LANGUAGE_UA || $language === self::LANGUAGE_RU) {
            return $language;
        }
        $locale = (string)$this->scopeConfig->getValue(self::XML_PATH_LOCALE, ScopeInterface::SCOPE_STORE, $storeId);

        return str_starts_with($locale, 'ru') ? self::LANGUAGE_RU : self::LANGUAGE_UA;
    }

    /**
     * Ref of the sender counterparty.
     *
     * @param int|null $storeId
     * @return string|null
     */
    public function getSenderCounterpartyRef(?int $storeId = null): ?string
    {
        return $this->getText('sender_counterparty', $storeId);
    }

    /**
     * Ref of the sender contact person.
     *
     * @param int|null $storeId
     * @return string|null
     */
    public function getSenderContactRef(?int $storeId = null): ?string
    {
        return $this->getText('sender_contact', $storeId);
    }

    /**
     * Phone typed in the settings; null means "use the contact person's phone".
     *
     * @param int|null $storeId
     * @return string|null
     */
    public function getSenderPhone(?int $storeId = null): ?string
    {
        return $this->getText('sender_phone', $storeId);
    }

    /**
     * Always 'warehouse' or 'doors'; anything else in the config silently falls back to 'warehouse'.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getSenderType(?int $storeId = null): string
    {
        return $this->getText('sender_type', $storeId) === self::SENDER_TYPE_DOORS
            ? self::SENDER_TYPE_DOORS
            : self::SENDER_TYPE_WAREHOUSE;
    }

    /**
     * Ref of the branch parcels are handed in at.
     *
     * @param int|null $storeId
     * @return string|null
     */
    public function getSenderWarehouseRef(?int $storeId = null): ?string
    {
        return $this->getText('sender_warehouse', $storeId);
    }

    /**
     * Ref of the sender address for courier pickup.
     *
     * @param int|null $storeId
     * @return string|null
     */
    public function getSenderAddressRef(?int $storeId = null): ?string
    {
        return $this->getText('sender_address', $storeId);
    }

    /**
     * Marking print format (one of the types allowed for the sender).
     *
     * @param int|null $storeId
     * @return string|null
     */
    public function getMarkingType(?int $storeId = null): ?string
    {
        return $this->getText('marking_type', $storeId);
    }

    /**
     * Waybill description template; %1 is the order number.
     *
     * @param int|null $storeId
     * @return string
     */
    public function getWaybillDescription(?int $storeId = null): string
    {
        return $this->getText('waybill_description', $storeId) ?? 'Order #%1';
    }

    /**
     * Hour (Europe/Kyiv) after which new waybills are dated tomorrow.
     *
     * @param int|null $storeId
     * @return int
     */
    public function getCutoffHour(?int $storeId = null): int
    {
        $hour = $this->getText('cutoff_hour', $storeId);

        return $hour !== null && ctype_digit($hour) && (int)$hour <= 23 ? (int)$hour : self::DEFAULT_CUTOFF_HOUR;
    }

    /**
     * Box used when the products have no size; parcel lockers need one.
     *
     * @param int|null $storeId
     * @return array{width: ?int, height: ?int, length: ?int} cm
     */
    public function getDefaultBox(?int $storeId = null): array
    {
        $box = [];
        foreach (self::DIMENSIONS as $dimension) {
            $value = $this->getText('default_' . $dimension, $storeId);
            $box[$dimension] = $value !== null && is_numeric($value) && (float)$value > 0
                ? (int)ceil((float)$value)
                : null;
        }

        return $box;
    }

    /**
     * Days after which a waybill is no longer tracked, whatever its status.
     *
     * @param int|null $storeId
     * @return int
     */
    public function getTrackingStopDays(?int $storeId = null): int
    {
        $days = $this->getText('tracking_stop_days', $storeId);

        return $days !== null && ctype_digit($days) && (int)$days > 0 ? (int)$days : 30;
    }

    /**
     * Days a number may stay "not found" before tracking stops.
     *
     * @param int|null $storeId
     * @return int
     */
    public function getTrackingNotFoundDays(?int $storeId = null): int
    {
        $days = $this->getText('tracking_not_found_days', $storeId);

        return $days !== null && ctype_digit($days) && (int)$days > 0 ? (int)$days : 7;
    }

    /**
     * Whether a Magento shipment with the tracking number is created with the waybill.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isShipmentCreated(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            sprintf(self::XML_PATH_SENDER, 'create_shipment'),
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Whether the customer gets the shipment email.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isCustomerNotified(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            sprintf(self::XML_PATH_SENDER, 'notify_customer'),
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Read a sender setting; empty means null.
     *
     * @param string $field
     * @param int|null $storeId
     * @return string|null
     */
    private function getText(string $field, ?int $storeId): ?string
    {
        $value = trim((string)$this->scopeConfig->getValue(
            sprintf(self::XML_PATH_SENDER, $field),
            ScopeInterface::SCOPE_STORE,
            $storeId
        ));

        return $value === '' ? null : $value;
    }

    /**
     * Read a per-method amount setting; empty, non-numeric or negative means null.
     *
     * @param string $prefix
     * @param DeliveryMethod $method
     * @param int|null $storeId
     * @return float|null
     */
    private function getAmount(string $prefix, DeliveryMethod $method, ?int $storeId): ?float
    {
        $value = trim((string)$this->scopeConfig->getValue(
            sprintf(self::XML_PATH_AMOUNT, $prefix, $method->configSuffix()),
            ScopeInterface::SCOPE_STORE,
            $storeId
        ));
        if ($value === '' || !is_numeric($value) || (float)$value < 0) {
            return null;
        }

        return (float)$value;
    }

    /**
     * Decrypt the stored API key; empty means null.
     *
     * @param mixed $value
     * @return string|null
     */
    private function decrypt(mixed $value): ?string
    {
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        // a plain key set outside the admin (env.php, config.php) is used as is
        if (!preg_match(self::ENCRYPTED_PATTERN, $value)) {
            return $value;
        }
        $apiKey = trim($this->encryptor->decrypt($value));

        return $apiKey === '' ? null : $apiKey;
    }
}
