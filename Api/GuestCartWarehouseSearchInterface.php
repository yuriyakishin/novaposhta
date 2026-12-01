<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

/**
 * Point suggestions for the parcel of a guest cart.
 *
 * @api
 */
interface GuestCartWarehouseSearchInterface
{
    /**
     * Points of the city that fit the cart parcel, for a guest cart.
     *
     * @param string $cartId masked cart ID
     * @param string $cityRef
     * @param string $serviceType
     * @param string|null $query
     * @param int $limit 1..50
     * @return \Yu\NovaPoshta\Api\Data\WarehouseInterface[]
     */
    public function search(
        string $cartId,
        string $cityRef,
        string $serviceType,
        ?string $query = null,
        int $limit = 50
    ): array;
}
