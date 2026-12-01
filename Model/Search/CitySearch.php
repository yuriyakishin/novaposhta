<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Search;

use Yu\NovaPoshta\Api\CitySearchInterface;
use Yu\NovaPoshta\Model\City;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\ResourceModel\City\CollectionFactory;

/**
 * Searches the local city directory by the beginning of the name in either language.
 */
class CitySearch implements CitySearchInterface
{
    private const MAX_LIMIT = 50;

    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly Config $config,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function search(string $query, int $limit = 20): array
    {
        $variants = QueryNormalizer::variants($query);
        if ($variants === []) {
            return [];
        }

        $collection = $this->collectionFactory->create();
        $connection = $collection->getConnection();
        $conditions = [];
        foreach (['main_table.name_ua', 'main_table.name_ru'] as $column) {
            foreach ($variants as $variant) {
                $pattern = QueryNormalizer::escapeLike($variant) . '%';
                $conditions[] = $connection->quoteInto($column . ' LIKE ?', $pattern);
            }
        }
        $collection->getSelect()->where(implode(' OR ', $conditions));
        $collection->addFieldToFilter('warehouse_count', ['gt' => 0]);
        $collection->setOrder('warehouse_count', 'DESC');
        $collection->setOrder('name_ua', 'ASC');
        $collection->setPageSize(max(1, min($limit, self::MAX_LIMIT)));
        $collection->setCurPage(1);

        $language = $this->config->getNameLanguage();
        $cities = [];
        foreach ($collection->getItems() as $city) {
            $city->setData(City::NAME_LANGUAGE, $language);
            $cities[] = $city;
        }

        return $cities;
    }
}
