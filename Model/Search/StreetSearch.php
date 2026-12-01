<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Search;

use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Api\Data\StreetInterface;
use Yu\NovaPoshta\Api\Data\StreetInterfaceFactory;
use Yu\NovaPoshta\Api\StreetSearchInterface;
use Yu\NovaPoshta\Exception\NotConfiguredException;
use Yu\NovaPoshta\Model\Api\NovaPoshtaProvider;
use Yu\NovaPoshta\Model\Cache\Type as CacheType;
use Yu\NovaPoshta\Model\ResourceModel\CityLookup;
use Yu\NovaPoshtaApi\Exception\NovaPoshtaException;
use Yu\NovaPoshtaApi\Model\Street;

/**
 * Asks the Nova Poshta API for street suggestions; results are cached for a day per city+query.
 */
class StreetSearch implements StreetSearchInterface
{
    private const CACHE_PREFIX = 'yu_np_street_';
    private const CACHE_LIFETIME = 86400;
    private const FAILURE_LIFETIME = 300;
    private const FAILURE = 'failed';
    private const MAX_LIMIT = 50;

    public function __construct(
        private readonly NovaPoshtaProvider $novaPoshtaProvider,
        private readonly CityLookup $cityLookup,
        private readonly StreetInterfaceFactory $streetFactory,
        private readonly CacheType $cache,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function search(string $cityRef, string $query, int $limit = 20): array
    {
        $cityRef = trim($cityRef);
        $query = QueryNormalizer::clean($query);
        // an open endpoint: only real directory cities reach the API with the store's key
        if (mb_strlen($query) < QueryNormalizer::MIN_LENGTH
            || !QueryNormalizer::isRef($cityRef)
            || !$this->cityLookup->isSelectable($cityRef)
        ) {
            return [];
        }
        $limit = max(1, min($limit, self::MAX_LIMIT));

        $cacheId = self::CACHE_PREFIX . hash('sha256', implode('|', [$cityRef, mb_strtolower($query), $limit]));
        $cached = $this->cache->load($cacheId);
        if ($cached === self::FAILURE) {
            return [];
        }
        if ($cached !== false) {
            return $this->toStreets((array)json_decode((string)$cached, true));
        }

        try {
            $page = $this->novaPoshtaProvider->forStore()->address()->getStreet($cityRef, $query, 1, $limit);
        } catch (NotConfiguredException) {
            return [];
        } catch (NovaPoshtaException $e) {
            $this->logger->warning('Nova Poshta street search failed: ' . $e->getMessage());
            $this->cache->save(self::FAILURE, $cacheId, [CacheType::CACHE_TAG], self::FAILURE_LIFETIME);

            return [];
        }

        $rows = [];
        foreach ($page->items as $street) {
            /** @var Street $street */
            if ($street->Ref === null || $street->Description === null) {
                continue;
            }
            $rows[] = [
                'ref' => (string)$street->Ref,
                'name' => trim(trim((string)$street->StreetsType) . ' ' . trim((string)$street->Description)),
                'type' => $street->StreetsTypeRef === null ? null : (string)$street->StreetsTypeRef,
            ];
        }
        $this->cache->save(
            json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $cacheId,
            [CacheType::CACHE_TAG],
            self::CACHE_LIFETIME
        );

        return $this->toStreets($rows);
    }

    /**
     * Street objects from the API answer; rows without Ref or name are skipped.
     *
     * @param array<mixed> $rows
     * @return list<StreetInterface>
     */
    private function toStreets(array $rows): array
    {
        $streets = [];
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['ref'], $row['name'])) {
                $streets[] = $this->streetFactory->create([
                    'ref' => (string)$row['ref'],
                    'name' => (string)$row['name'],
                    'type' => isset($row['type']) ? (string)$row['type'] : null,
                ]);
            }
        }

        return $streets;
    }
}
