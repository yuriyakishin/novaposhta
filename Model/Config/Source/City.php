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
        return array_merge(
            [['value' => '', 'label' => __('-- Please Select --')]],
            $this->getCityOptions(false)
        );
    }

    /**
     * City options without the empty "please select" option.
     *
     * @param bool $townsOnly skip villages and other settlement types
     * @return list<array{value: string, label: string}>
     */
    public function getCityOptions(bool $townsOnly): array
    {
        $options = [];
        foreach ($this->cityLookup->getSelectableCities($townsOnly) as $city) {
            $options[] = [
                'value' => $city['ref'],
                'label' => $this->formatLabel($city['name'], $city['area']),
            ];
        }

        return $options;
    }

    /**
     * City name with its region, unless the name already carries it.
     *
     * @param string $name
     * @param string|null $area
     * @return string
     */
    private function formatLabel(string $name, ?string $area): string
    {
        // repeated names come as "Name (Region обл.)", sometimes with the region shortened
        if ($area === null || str_contains($name, $area) || str_contains($name, 'обл.')) {
            return $name;
        }

        return sprintf('%s (%s)', $name, $area);
    }
}
