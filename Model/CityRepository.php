<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Yu\NovaPoshta\Api\CityRepositoryInterface;
use Yu\NovaPoshta\Api\Data\CityInterface;
use Yu\NovaPoshta\Api\Data\CitySearchResultsInterface;
use Yu\NovaPoshta\Api\Data\CitySearchResultsInterfaceFactory;
use Yu\NovaPoshta\Model\ResourceModel\City as CityResource;
use Yu\NovaPoshta\Model\ResourceModel\City\CollectionFactory;

/**
 * Read-only access to the city directory; names are localized to the requested store.
 */
class CityRepository implements CityRepositoryInterface
{
    public function __construct(
        private readonly CityFactory $cityFactory,
        private readonly CityResource $cityResource,
        private readonly CollectionFactory $collectionFactory,
        private readonly CollectionProcessorInterface $collectionProcessor,
        private readonly CitySearchResultsInterfaceFactory $searchResultsFactory,
        private readonly Config $config,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getByRef(string $ref, ?int $storeId = null): CityInterface
    {
        $city = $this->cityFactory->create();
        $this->cityResource->load($city, $ref, 'ref');
        if ($city->getId() === null) {
            throw NoSuchEntityException::singleField('ref', $ref);
        }
        $city->setData(City::NAME_LANGUAGE, $this->config->getNameLanguage($storeId));

        return $city;
    }

    /**
     * @inheritdoc
     */
    public function getList(SearchCriteriaInterface $searchCriteria, ?int $storeId = null): CitySearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);
        $language = $this->config->getNameLanguage($storeId);
        $items = [];
        foreach ($collection->getItems() as $city) {
            $city->setData(City::NAME_LANGUAGE, $language);
            $items[] = $city;
        }

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);
        $searchResults->setItems($items);
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }
}
