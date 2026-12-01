<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

use Yu\NovaPoshta\Api\Data\ParcelInterface;
use Yu\NovaPoshta\Api\Data\RateInterface;

/**
 * Store rules first (free from amount, fixed price), then the Nova Poshta tariff, then the fallback price.
 */
interface RateCalculatorInterface
{
    /**
     * Price and delivery date of a method to the city, after the shop price rules.
     *
     * @param string $serviceType
     * @param string $cityRecipientRef
     * @param ParcelInterface $parcel
     * @param int|null $storeId
     * @return RateInterface|null null hides the method
     */
    public function calculate(
        string $serviceType,
        string $cityRecipientRef,
        ParcelInterface $parcel,
        ?int $storeId = null
    ): ?RateInterface;
}
