<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Rate;

use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Api\Data\ParcelInterface;
use Yu\NovaPoshta\Exception\NotConfiguredException;
use Yu\NovaPoshta\Model\Api\NovaPoshtaProvider;
use Yu\NovaPoshta\Model\Cache\Type as CacheType;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshtaApi\Enum\CargoType;
use Yu\NovaPoshtaApi\Exception\NovaPoshtaException;
use Yu\NovaPoshtaApi\Model\Parameters;

/**
 * Nova Poshta tariff for a parcel, cached; null when it cannot be obtained.
 */
class TariffProvider
{
    private const CACHE_PREFIX = 'yu_np_tariff_';
    private const CACHE_LIFETIME = 86400;
    // a failed answer is remembered briefly so a slow API does not stall every checkout step
    private const FAILURE_LIFETIME = 300;
    private const FAILURE = 'failed';
    // rounding keeps the number of distinct cached requests small
    private const WEIGHT_STEP = 0.5;
    private const COST_STEP = 100;
    // Nova Poshta dates are local to Ukraine
    private const TIMEZONE = 'Europe/Kyiv';

    public function __construct(
        private readonly NovaPoshtaProvider $novaPoshtaProvider,
        private readonly Config $config,
        private readonly CurrencyConverter $currencyConverter,
        private readonly CacheType $cache,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Nova Poshta tariff for the parcel to the city; null when it cannot be obtained.
     *
     * @param string $serviceType
     * @param string $cityRecipientRef
     * @param ParcelInterface $parcel
     * @param int|null $storeId
     * @return float|null base currency
     */
    public function getCost(
        string $serviceType,
        string $cityRecipientRef,
        ParcelInterface $parcel,
        ?int $storeId = null
    ): ?float {
        $citySender = $this->config->getSenderCityRef($storeId);
        $declaredCost = $this->currencyConverter->toUah($parcel->getDeclaredCost(), $storeId);
        if ($citySender === null || $declaredCost === null) {
            $this->logger->warning('Nova Poshta: Sender City is not configured — shipping rates are hidden.');
            return null;
        }
        $properties = [
            'CitySender' => $citySender,
            'CityRecipient' => $cityRecipientRef,
            'ServiceType' => $serviceType,
            'CargoType' => CargoType::Parcel->value,
            'Weight' => max(self::WEIGHT_STEP, ceil($parcel->getWeight() / self::WEIGHT_STEP) * self::WEIGHT_STEP),
            'Cost' => max(self::COST_STEP, (int)ceil($declaredCost / self::COST_STEP) * self::COST_STEP),
            'SeatsAmount' => 1,
            // without it the API adds a warning to every answer; also renews the cached tariff daily
            'DateTime' => (new \DateTimeImmutable('today', new \DateTimeZone(self::TIMEZONE)))->format('d.m.Y'),
        ];

        $cacheId = self::CACHE_PREFIX . hash('sha256', json_encode($properties, JSON_THROW_ON_ERROR));
        $cached = $this->cache->load($cacheId);
        if ($cached === self::FAILURE) {
            return null;
        }
        if ($cached !== false) {
            return $this->currencyConverter->fromUah((float)$cached, $storeId);
        }

        try {
            $price = $this->novaPoshtaProvider->forStore($storeId)
                ->internetDocument()
                ->getDocumentPrice(new Parameters($properties));
        } catch (NotConfiguredException) {
            return null;
        } catch (NovaPoshtaException $e) {
            $this->logger->warning(sprintf('Nova Poshta tariff for %s failed: %s', $serviceType, $e->getMessage()));
            $this->cache->save(self::FAILURE, $cacheId, [CacheType::CACHE_TAG], self::FAILURE_LIFETIME);

            return null;
        }
        $cost = (float)$price->Cost;
        $this->cache->save((string)$cost, $cacheId, [CacheType::CACHE_TAG], self::CACHE_LIFETIME);

        return $this->currencyConverter->fromUah($cost, $storeId);
    }
}
