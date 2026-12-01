<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;

class Method implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => DeliveryMethod::Warehouse->value, 'label' => __('To a branch')],
            ['value' => DeliveryMethod::Postomat->value, 'label' => __('To a parcel locker')],
            ['value' => DeliveryMethod::Door->value, 'label' => __('Courier to the door')],
        ];
    }
}
