<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\ResourceModel\Warehouse\CollectionFactory;
use Yu\NovaPoshtaApi\Enum\WarehouseCategory;
use Yu\NovaPoshtaApi\Model\Warehouse;

/**
 * Branches of the saved sender city.
 */
class SenderWarehouse implements OptionSourceInterface
{
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly Config $config,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => __('-- Please Select --')]];
        $cityRef = $this->config->getSenderCityRef();
        if ($cityRef === null) {
            return $options;
        }
        $collection = $this->collectionFactory->create();
        $collection->addFieldToFilter('city_ref', $cityRef);
        $collection->addFieldToFilter('category', WarehouseCategory::Branch->value);
        $collection->addFieldToFilter('status', Warehouse::STATUS_WORKING);
        $collection->setOrder('number', 'ASC');
        foreach ($collection as $warehouse) {
            $options[] = ['value' => $warehouse->getRef(), 'label' => $warehouse->getData('name_ua')];
        }

        return $options;
    }
}
