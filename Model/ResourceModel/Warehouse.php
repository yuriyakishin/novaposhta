<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Warehouse extends AbstractDb
{
    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(DirectoryWriter::WAREHOUSE_TABLE, 'warehouse_id');
    }
}
