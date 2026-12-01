<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Yu\NovaPoshta\Model\ResourceModel\CityLookup;

/**
 * Cities with points, for the sender city and quick-pick settings.
 */
class City implements OptionSourceInterface
{
    public function __construct(
        private readonly CityLookup $cityLookup,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => __('-- Please Select --')]];
        foreach ($this->cityLookup->getSelectableCities() as $city) {
            $options[] = [
                'value' => $city['ref'],
                'label' => $city['area'] === null ? $city['name'] : sprintf('%s (%s)', $city['name'], $city['area']),
            ];
        }

        return $options;
    }
}
