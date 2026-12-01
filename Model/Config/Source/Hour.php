<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class Hour implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        $options = [];
        for ($hour = 0; $hour <= 23; $hour++) {
            $options[] = ['value' => (string)$hour, 'label' => sprintf('%02d:00', $hour)];
        }

        return $options;
    }
}
