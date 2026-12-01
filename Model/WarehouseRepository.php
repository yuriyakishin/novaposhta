<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Yu\NovaPoshta\Api\Data\WarehouseInterface;
use Yu\NovaPoshta\Api\Data\WarehouseSearchResultsInterface;
use Yu\NovaPoshta\Api\Data\WarehouseSearchResultsInterfaceFactory;
use Yu\NovaPoshta\Api\WarehouseRepositoryInterface;
use Yu\NovaPoshta\Model\ResourceModel\Warehouse as WarehouseResource;
use Yu\NovaPoshta\Model\ResourceModel\Warehouse\CollectionFactory;

/**
 * Read-only access to the point directory; names are localized to the requested store.
 */
class WarehouseRepository implements WarehouseRepositoryInterface
{
    public function __construct(
        private readonly WarehouseFactory $warehouseFactory,
        private readonly WarehouseResource $warehouseResource,
        private readonly CollectionFactory $collectionFactory,
        private readonly CollectionProcessorInterface $collectionProcessor,
        private readonly WarehouseSearchResultsInterfaceFactory $searchResultsFactory,
        private readonly Config $config,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getByRef(string $ref, ?int $storeId = null): WarehouseInterface
    {
        $warehouse = $this->warehouseFactory->create();
        $this->warehouseResource->load($warehouse, $ref, 'ref');
        if ($warehouse->getId() === null) {
            throw NoSuchEntityException::singleField('ref', $ref);
        }
        $warehouse->setData(Warehouse::NAME_LANGUAGE, $this->config->getNameLanguage($storeId));

        return $warehouse;
    }

    /**
     * @inheritdoc
     */
    public function getList(
        SearchCriteriaInterface $searchCriteria,
        ?int $storeId = null
    ): WarehouseSearchResultsInterface {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);
        $language = $this->config->getNameLanguage($storeId);
        $items = [];
        foreach ($collection->getItems() as $warehouse) {
            $warehouse->setData(Warehouse::NAME_LANGUAGE, $language);
            $items[] = $warehouse;
        }

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);
        $searchResults->setItems($items);
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }
}
