<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Towns for the quick-pick multiselect: no villages, no empty "please select" option.
 */
class FastCity implements OptionSourceInterface
{
    public function __construct(
        private readonly City $citySource,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return $this->citySource->getCityOptions(true);
    }
}
