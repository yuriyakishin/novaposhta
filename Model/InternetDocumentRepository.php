<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterface;
use Yu\NovaPoshta\Api\Data\InternetDocumentSearchResultsInterface;
use Yu\NovaPoshta\Api\Data\InternetDocumentSearchResultsInterfaceFactory;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;
use Yu\NovaPoshta\Model\ResourceModel\InternetDocument as InternetDocumentResource;
use Yu\NovaPoshta\Model\ResourceModel\InternetDocument\CollectionFactory;

/**
 * Persistence for waybill records; deletion goes through InternetDocumentManagementInterface, not here.
 */
class InternetDocumentRepository implements InternetDocumentRepositoryInterface
{
    public function __construct(
        private readonly InternetDocumentFactory $documentFactory,
        private readonly InternetDocumentResource $documentResource,
        private readonly CollectionFactory $collectionFactory,
        private readonly CollectionProcessorInterface $collectionProcessor,
        private readonly InternetDocumentSearchResultsInterfaceFactory $searchResultsFactory,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getById(int $id): InternetDocumentInterface
    {
        $document = $this->documentFactory->create();
        $this->documentResource->load($document, $id);
        if ($document->getId() === null) {
            throw NoSuchEntityException::singleField('entity_id', $id);
        }

        return $document;
    }

    /**
     * @inheritdoc
     */
    public function getByNumber(string $number): InternetDocumentInterface
    {
        $document = $this->documentFactory->create();
        $this->documentResource->load($document, $number, 'ttn_number');
        if ($document->getId() === null) {
            throw NoSuchEntityException::singleField('ttn_number', $number);
        }

        return $document;
    }

    /**
     * @inheritdoc
     */
    public function getByOrderId(int $orderId): array
    {
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('order_id', $orderId);
        $collection->setOrder('entity_id', 'ASC');

        return array_values($collection->getItems());
    }

    /**
     * @inheritdoc
     */
    public function getList(SearchCriteriaInterface $searchCriteria): InternetDocumentSearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);
        $searchResults->setItems(array_values($collection->getItems()));
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }

    /**
     * @inheritdoc
     */
    public function save(InternetDocumentInterface $document): InternetDocumentInterface
    {
        try {
            /** @var InternetDocument $document */
            $this->documentResource->save($document);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not save the Nova Poshta waybill: %1', $e->getMessage()), $e);
        }

        return $document;
    }
}
