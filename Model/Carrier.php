<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Address\RateResult\ErrorFactory;
use Magento\Quote\Model\Quote\Address\RateResult\MethodFactory;
use Magento\Shipping\Model\Carrier\AbstractCarrier;
use Magento\Shipping\Model\Carrier\CarrierInterface;
use Magento\Shipping\Model\Rate\Result;
use Magento\Shipping\Model\Rate\ResultFactory;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Api\ParcelResolverInterface;
use Yu\NovaPoshta\Api\RateCalculatorInterface;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;
use Yu\NovaPoshta\Model\Carrier\DestinationResolver;
use Yu\NovaPoshta\Model\Carrier\ServiceTypeResolver;
use Yu\NovaPoshta\Model\Delivery\AddressFields;
use Yu\NovaPoshta\Model\Payment\CashOnDelivery;
use Yu\NovaPoshta\Model\ResourceModel\WarehouseSelect;

/**
 * Nova Poshta delivery to a branch, a parcel locker or the door; works from the rate request alone.
 */
class Carrier extends AbstractCarrier implements CarrierInterface
{
    public const CODE = 'novaposhta';
    public const COUNTRY = 'UA';

    /**
     * @var string
     */
    protected $_code = self::CODE;

    /**
     * @var bool
     */
    protected $_isFixed = true;

    public function __construct(
        ScopeConfigInterface $scopeConfig,
        ErrorFactory $rateErrorFactory,
        LoggerInterface $logger,
        private readonly ResultFactory $rateResultFactory,
        private readonly MethodFactory $rateMethodFactory,
        private readonly DestinationResolver $destinationResolver,
        private readonly ParcelResolverInterface $parcelResolver,
        private readonly RateCalculatorInterface $rateCalculator,
        private readonly WarehouseSelect $warehouseSelect,
        private readonly ServiceTypeResolver $serviceTypeResolver,
        array $data = []
    ) {
        parent::__construct($scopeConfig, $rateErrorFactory, $logger, $data);
    }

    /**
     * Rates for every enabled method that has a fitting point and a price.
     *
     * @param RateRequest $request
     * @return Result|bool false hides the carrier
     */
    public function collectRates(RateRequest $request): Result|bool
    {
        if (!$this->getConfigFlag('active')) {
            return false;
        }
        $country = (string)$request->getDestCountryId();
        if ($country !== '' && $country !== self::COUNTRY) {
            return false;
        }
        $cityRef = $this->destinationResolver->resolve($request);
        if ($cityRef === null) {
            return false;
        }

        $parcel = $this->parcelResolver->fromRateRequest($request);
        $storeId = $request->getStoreId() === null ? null : (int)$request->getStoreId();
        $result = $this->rateResultFactory->create();
        foreach ($this->enabledMethods() as $method) {
            if ($method !== DeliveryMethod::Door
                && !$this->warehouseSelect->hasSelectable($cityRef, $method->categories(), $parcel)
            ) {
                continue;
            }
            $rate = $this->rateCalculator->calculate(
                $this->serviceTypeResolver->resolve($method, $storeId)->value,
                $cityRef,
                $parcel,
                $storeId
            );
            if ($rate === null) {
                continue;
            }
            // a cart rule may grant free shipping for the whole cart
            $price = $request->getFreeShipping() ? 0.0 : $rate->getPrice();

            $rateMethod = $this->rateMethodFactory->create();
            $rateMethod->setCarrier(self::CODE);
            $rateMethod->setCarrierTitle((string)$this->getConfigData('title'));
            $rateMethod->setMethod($method->value);
            $rateMethod->setMethodTitle($this->getMethodTitle($method, $price, $storeId));
            $rateMethod->setPrice($price);
            $rateMethod->setCost($rate->getCarrierCost() ?? $price);
            $rateMethod->setData(AddressFields::RATE_CARRIER_COST, $rate->getCarrierCost());
            $rateMethod->setData(AddressFields::RATE_DELIVERY_DATE, $rate->getDeliveryDate());
            $result->append($rateMethod);
        }

        return $result;
    }

    /**
     * Enabled methods with their customer-facing names.
     *
     * @return array<string, string> method code => name
     */
    public function getAllowedMethods(): array
    {
        $methods = [];
        foreach ($this->enabledMethods() as $method) {
            $methods[$method->value] = (string)$this->getConfigData($method->nameField());
        }

        return $methods;
    }

    /**
     * Methods enabled in the settings.
     *
     * @return list<DeliveryMethod> in a fixed order, whatever the order in the setting
     */
    private function enabledMethods(): array
    {
        $allowed = array_map('trim', explode(',', (string)$this->getConfigData('allowed_methods')));

        return array_values(array_filter(
            DeliveryMethod::cases(),
            static fn (DeliveryMethod $method): bool => in_array($method->value, $allowed, true)
        ));
    }

    /**
     * Cash on delivery always makes the customer pay Nova Poshta, so a free method is free only when paid online.
     *
     * @param DeliveryMethod $method
     * @param float $price
     * @param int|null $storeId
     * @return string
     */
    private function getMethodTitle(DeliveryMethod $method, float $price, ?int $storeId): string
    {
        $title = (string)$this->getConfigData($method->nameField());
        if ($price <= 0.0
            && $this->_scopeConfig->isSetFlag(CashOnDelivery::XML_PATH_ACTIVE, ScopeInterface::SCOPE_STORE, $storeId)
        ) {
            $title .= ' ' . __('(free with online payment)');
        }

        return $title;
    }
}
