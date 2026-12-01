<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Yu\NovaPoshta\Api\Data\WarehouseInterface;
use Yu\NovaPoshta\Api\Data\WarehouseSearchResultsInterface;

/**
 * Read access to the point directory; there is no getById because IDs change on re-import.
 *
 * @api
 */
interface WarehouseRepositoryInterface
{
    /**
     * Point by its Nova Poshta Ref.
     *
     * @param string $ref
     * @param int|null $storeId store whose language names are returned in
     * @return \Yu\NovaPoshta\Api\Data\WarehouseInterface
     * @throws NoSuchEntityException
     */
    public function getByRef(string $ref, ?int $storeId = null): WarehouseInterface;

    /**
     * Points matching the search criteria.
     *
     * @param SearchCriteriaInterface $searchCriteria
     * @param int|null $storeId
     * @return \Yu\NovaPoshta\Api\Data\WarehouseSearchResultsInterface
     */
    public function getList(
        SearchCriteriaInterface $searchCriteria,
        ?int $storeId = null
    ): WarehouseSearchResultsInterface;
}
