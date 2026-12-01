<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Yu\NovaPoshta\Model\Config;

class Language implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => '', 'label' => __('By store locale')],
            ['value' => Config::LANGUAGE_UA, 'label' => __('Ukrainian')],
            ['value' => Config::LANGUAGE_RU, 'label' => __('Russian')],
        ];
    }
}
