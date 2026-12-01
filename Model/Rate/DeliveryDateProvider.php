<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Rate;

use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Exception\NotConfiguredException;
use Yu\NovaPoshta\Model\Api\NovaPoshtaProvider;
use Yu\NovaPoshta\Model\Cache\Type as CacheType;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshtaApi\Model\Parameters;

/**
 * Expected delivery date for a parcel sent today, cached per city pair and service type.
 */
class DeliveryDateProvider
{
    private const CACHE_PREFIX = 'yu_np_delivery_date_';
    private const CACHE_LIFETIME = 86400;
    private const FAILURE_LIFETIME = 300;
    private const FAILURE = 'failed';
    // Nova Poshta dates are local to Ukraine
    private const TIMEZONE = 'Europe/Kyiv';

    public function __construct(
        private readonly NovaPoshtaProvider $novaPoshtaProvider,
        private readonly Config $config,
        private readonly CacheType $cache,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Estimated delivery date to the city; null when it cannot be obtained.
     *
     * @param string $serviceType
     * @param string $cityRecipientRef
     * @param int|null $storeId
     * @return string|null Y-m-d
     */
    public function getDate(string $serviceType, string $cityRecipientRef, ?int $storeId = null): ?string
    {
        $citySender = $this->config->getSenderCityRef($storeId);
        if ($citySender === null) {
            return null;
        }
        $today = new \DateTimeImmutable('today', new \DateTimeZone(self::TIMEZONE));
        $cacheId = self::CACHE_PREFIX . hash(
            'sha256',
            implode('|', [$citySender, $cityRecipientRef, $serviceType, $today->format('Y-m-d')])
        );
        $cached = $this->cache->load($cacheId);
        if ($cached === self::FAILURE) {
            return null;
        }
        if ($cached !== false) {
            return (string)$cached;
        }

        try {
            $result = $this->novaPoshtaProvider->forStore($storeId)
                ->internetDocument()
                ->getDocumentDeliveryDate(new Parameters([
                    'DateTime' => $today,
                    'ServiceType' => $serviceType,
                    'CitySender' => $citySender,
                    'CityRecipient' => $cityRecipientRef,
                ]));
            $raw = $result->DeliveryDate;
            if (!is_array($raw) || !isset($raw['date'])) {
                throw new \UnexpectedValueException('no date in the answer');
            }
            $date = (new \DateTimeImmutable(
                (string)$raw['date'],
                new \DateTimeZone((string)($raw['timezone'] ?? self::TIMEZONE))
            ))->format('Y-m-d');
        } catch (NotConfiguredException) {
            return null;
        } catch (\Exception $e) {
            // the date is a hint for the customer; checkout goes on without it
            $this->logger->warning(
                sprintf('Nova Poshta delivery date for %s failed: %s', $serviceType, $e->getMessage())
            );
            $this->cache->save(self::FAILURE, $cacheId, [CacheType::CACHE_TAG], self::FAILURE_LIFETIME);

            return null;
        }
        $this->cache->save($date, $cacheId, [CacheType::CACHE_TAG], self::CACHE_LIFETIME);

        return $date;
    }
}
