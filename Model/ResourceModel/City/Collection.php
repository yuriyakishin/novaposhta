<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\ResourceModel\City;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Yu\NovaPoshta\Model\City;
use Yu\NovaPoshta\Model\ResourceModel\City as CityResource;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'city_id';

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(City::class, CityResource::class);
    }
}
