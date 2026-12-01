<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\Sender\SenderDirectory;
use Yu\NovaPoshtaApi\Enum\MarkingType as ApiMarkingType;

/**
 * Label formats; only the ones the contract allows once the sender is saved.
 */
class MarkingType implements OptionSourceInterface
{
    private const LABELS = [
        'm100x100' => '100 × 100 mm',
        'm100x130' => '100 × 130 mm',
        'm85x85A4' => '85 × 85 mm on A4',
        'm70x100' => '70 × 100 mm',
        'm70x100A4' => '70 × 100 mm on A4',
    ];

    public function __construct(
        private readonly SenderDirectory $senderDirectory,
        private readonly Config $config,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        $counterpartyRef = $this->config->getSenderCounterpartyRef();
        $types = $counterpartyRef === null ? [] : $this->senderDirectory->getAllowedMarkingTypes($counterpartyRef);
        if ($types === []) {
            $types = ApiMarkingType::cases();
        }

        return array_map(
            static fn (ApiMarkingType $type): array => [
                'value' => $type->value,
                'label' => self::LABELS[$type->value] ?? $type->value,
            ],
            $types
        );
    }
}
