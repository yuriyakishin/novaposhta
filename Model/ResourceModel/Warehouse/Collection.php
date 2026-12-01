<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\ResourceModel\Warehouse;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Yu\NovaPoshta\Model\ResourceModel\Warehouse as WarehouseResource;
use Yu\NovaPoshta\Model\Warehouse;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'warehouse_id';

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(Warehouse::class, WarehouseResource::class);
    }
}
