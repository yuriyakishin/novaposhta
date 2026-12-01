<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Checkout;

use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Store\Model\StoreManagerInterface;
use Yu\NovaPoshta\Api\CityRepositoryInterface;
use Yu\NovaPoshta\Model\Carrier;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\Search\QueryNormalizer;

/**
 * Settings the checkout scripts need; nothing when the carrier is off.
 */
class ConfigProvider implements ConfigProviderInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly CityRepositoryInterface $cityRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly StoreManagerInterface $storeManager,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getConfig(): array
    {
        $storeId = (int)$this->storeManager->getStore()->getId();
        if (!$this->config->isActive($storeId)) {
            return [];
        }
        $serviceTypes = [];
        foreach (DeliveryMethod::cases() as $method) {
            $serviceTypes[$method->value] = $method->serviceType()->value;
        }

        return [
            'novaPoshta' => [
                'carrierCode' => Carrier::CODE,
                'countryId' => Carrier::COUNTRY,
                'serviceTypes' => $serviceTypes,
                'minQueryLength' => QueryNormalizer::MIN_LENGTH,
                'fastCities' => $this->getFastCities($storeId),
            ],
        ];
    }

    /**
     * Cities shown as quick picks at checkout.
     *
     * @param int $storeId
     * @return list<array{ref: string, name: string}>
     */
    private function getFastCities(int $storeId): array
    {
        $refs = $this->config->getFastCityRefs($storeId);
        if ($refs === []) {
            return [];
        }
        $criteria = $this->searchCriteriaBuilder->addFilter('ref', $refs, 'in')->create();
        $names = [];
        foreach ($this->cityRepository->getList($criteria, $storeId)->getItems() as $city) {
            $names[$city->getRef()] = $city->getName();
        }
        $cities = [];
        foreach ($refs as $ref) {
            if (isset($names[$ref])) {
                $cities[] = ['ref' => $ref, 'name' => $names[$ref]];
            }
        }

        return $cities;
    }
}
