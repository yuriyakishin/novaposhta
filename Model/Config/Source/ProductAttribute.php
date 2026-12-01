<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Config\Source;

use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Numeric-looking product attributes that may hold a box dimension.
 */
class ProductAttribute implements OptionSourceInterface
{
    public function __construct(
        private readonly CollectionFactory $collectionFactory,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        $collection = $this->collectionFactory->create()
            ->addFieldToFilter('frontend_input', ['in' => ['text', 'weight']])
            ->addFieldToFilter('backend_type', ['in' => ['decimal', 'int', 'varchar']])
            ->setOrder('frontend_label', 'ASC');

        $options = [['value' => '', 'label' => __('-- Not Used --')]];
        foreach ($collection as $attribute) {
            $code = (string)$attribute->getAttributeCode();
            $label = (string)$attribute->getFrontendLabel();
            $options[] = ['value' => $code, 'label' => $label === '' ? $code : sprintf('%s (%s)', $label, $code)];
        }

        return $options;
    }
}
