<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Search;

use Yu\NovaPoshta\Api\Data\ParcelInterface;
use Yu\NovaPoshta\Api\WarehouseSearchInterface;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\ResourceModel\Warehouse\CollectionFactory;
use Yu\NovaPoshta\Model\ResourceModel\WarehouseSelect;
use Yu\NovaPoshta\Model\Warehouse;

/**
 * Searches the local point directory; filters by city, service type and parcel dimensions.
 */
class WarehouseSearch implements WarehouseSearchInterface
{
    private const MAX_LIMIT = 50;
    private const TEXT_COLUMNS = ['name_ua', 'name_ru', 'address_ua', 'address_ru'];

    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly WarehouseSelect $warehouseSelect,
        private readonly Config $config,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function search(
        string $cityRef,
        string $serviceType,
        ?string $query = null,
        ?ParcelInterface $parcel = null,
        int $limit = 50,
        ?int $storeId = null
    ): array {
        $method = DeliveryMethod::fromServiceType($serviceType);
        if ($method === null || $method->categories() === [] || trim($cityRef) === '') {
            return [];
        }

        $collection = $this->collectionFactory->create();
        $select = $collection->getSelect();
        $this->warehouseSelect->applySelectable($select, $cityRef, $method->categories(), $parcel);

        $query = QueryNormalizer::clean((string)$query);
        if ($query !== '' && ctype_digit($query)) {
            $select->where('CAST(main_table.number AS CHAR) LIKE ?', $query . '%');
        } elseif ($query !== '') {
            $connection = $collection->getConnection();
            $conditions = [];
            foreach (QueryNormalizer::variants($query) ?: [$query] as $variant) {
                foreach (self::TEXT_COLUMNS as $column) {
                    $conditions[] = $connection->quoteInto(
                        'main_table.' . $column . ' LIKE ?',
                        '%' . QueryNormalizer::escapeLike($variant) . '%'
                    );
                }
            }
            $select->where(implode(' OR ', $conditions));
        }
        $collection->setOrder('number', 'ASC');
        $collection->setPageSize(max(1, min($limit, self::MAX_LIMIT)));
        $collection->setCurPage(1);

        $language = $this->config->getNameLanguage($storeId);
        $warehouses = [];
        foreach ($collection->getItems() as $warehouse) {
            $warehouse->setData(Warehouse::NAME_LANGUAGE, $language);
            $warehouses[] = $warehouse;
        }

        return $warehouses;
    }
}
