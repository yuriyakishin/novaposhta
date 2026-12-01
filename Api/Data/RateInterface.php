<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api\Data;

/**
 * Price of one delivery method for one parcel.
 */
interface RateInterface
{
    /**
     * Amount added to the order, base currency.
     *
     * @return float
     */
    public function getPrice(): float;

    /**
     * Nova Poshta tariff, base currency; null when it could not be obtained.
     *
     * @return float|null
     */
    public function getCarrierCost(): ?float;

    /**
     * Expected delivery, Y-m-d; null when not shown or unknown.
     *
     * @return string|null
     */
    public function getDeliveryDate(): ?string;

    /**
     * The price is the fallback price because the tariff could not be obtained.
     *
     * @return bool
     */
    public function isFallback(): bool;
}
