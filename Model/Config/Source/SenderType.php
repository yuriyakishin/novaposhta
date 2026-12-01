<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Yu\NovaPoshta\Model\Config;

class SenderType implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => Config::SENDER_TYPE_WAREHOUSE, 'label' => __('I hand parcels in at a branch')],
            ['value' => Config::SENDER_TYPE_DOORS, 'label' => __('A courier picks parcels up')],
        ];
    }
}
