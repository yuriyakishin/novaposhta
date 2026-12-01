<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Yu\NovaPoshta\Api\Data\CityInterface;
use Yu\NovaPoshta\Api\Data\CitySearchResultsInterface;

/**
 * Read access to the city directory; there is no getById because IDs change on re-import.
 *
 * @api
 */
interface CityRepositoryInterface
{
    /**
     * City by its Nova Poshta Ref.
     *
     * @param string $ref
     * @param int|null $storeId store whose language names are returned in
     * @return \Yu\NovaPoshta\Api\Data\CityInterface
     * @throws NoSuchEntityException
     */
    public function getByRef(string $ref, ?int $storeId = null): CityInterface;

    /**
     * Cities matching the search criteria.
     *
     * @param SearchCriteriaInterface $searchCriteria
     * @param int|null $storeId
     * @return \Yu\NovaPoshta\Api\Data\CitySearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria, ?int $storeId = null): CitySearchResultsInterface;
}
