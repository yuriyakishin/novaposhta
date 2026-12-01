<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterface;
use Yu\NovaPoshta\Api\Data\InternetDocumentSearchResultsInterface;

/**
 * Stored waybills; they are deleted only together with Nova Poshta, see InternetDocumentManagementInterface.
 *
 * @api
 */
interface InternetDocumentRepositoryInterface
{
    /**
     * Waybill by its ID.
     *
     * @param int $id
     * @return \Yu\NovaPoshta\Api\Data\InternetDocumentInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $id): InternetDocumentInterface;

    /**
     * Waybill by its Nova Poshta number.
     *
     * @param string $number
     * @return \Yu\NovaPoshta\Api\Data\InternetDocumentInterface
     * @throws NoSuchEntityException
     */
    public function getByNumber(string $number): InternetDocumentInterface;

    /**
     * All waybills of the order.
     *
     * @param int $orderId
     * @return \Yu\NovaPoshta\Api\Data\InternetDocumentInterface[] oldest first
     */
    public function getByOrderId(int $orderId): array;

    /**
     * Waybills matching the search criteria.
     *
     * @param SearchCriteriaInterface $searchCriteria
     * @return \Yu\NovaPoshta\Api\Data\InternetDocumentSearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): InternetDocumentSearchResultsInterface;

    /**
     * Save the waybill record.
     *
     * @param \Yu\NovaPoshta\Api\Data\InternetDocumentInterface $document
     * @return \Yu\NovaPoshta\Api\Data\InternetDocumentInterface
     * @throws CouldNotSaveException
     */
    public function save(InternetDocumentInterface $document): InternetDocumentInterface;
}
