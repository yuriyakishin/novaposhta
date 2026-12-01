<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Data;

use Yu\NovaPoshta\Api\Data\RateInterface;

class Rate implements RateInterface
{
    public function __construct(
        private readonly float $price,
        private readonly ?float $carrierCost,
        private readonly ?string $deliveryDate,
        private readonly bool $isFallback,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getPrice(): float
    {
        return $this->price;
    }

    /**
     * @inheritdoc
     */
    public function getCarrierCost(): ?float
    {
        return $this->carrierCost;
    }

    /**
     * @inheritdoc
     */
    public function getDeliveryDate(): ?string
    {
        return $this->deliveryDate;
    }

    /**
     * @inheritdoc
     */
    public function isFallback(): bool
    {
        return $this->isFallback;
    }
}
