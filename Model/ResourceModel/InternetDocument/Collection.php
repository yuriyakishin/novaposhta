<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\ResourceModel\InternetDocument;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Yu\NovaPoshta\Model\InternetDocument;
use Yu\NovaPoshta\Model\ResourceModel\InternetDocument as InternetDocumentResource;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'entity_id';

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(InternetDocument::class, InternetDocumentResource::class);
    }
}
