<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class InternetDocument extends AbstractDb
{
    public const TABLE = 'novaposhta_shipment';

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE, 'entity_id');
    }
}
