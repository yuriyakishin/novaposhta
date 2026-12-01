<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Cities for a multiselect: the list without the empty "please select" option.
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
        return array_values(array_filter(
            $this->citySource->toOptionArray(),
            static fn (array $option): bool => $option['value'] !== ''
        ));
    }
}
