<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

use Yu\NovaPoshta\Api\Data\ParcelInterface;

/**
 * Point suggestions for a city and service type: only selectable points the parcel fits.
 *
 * @api
 */
interface WarehouseSearchInterface
{
    /**
     * Points of the city for the service type.
     *
     * A query of digits looks for the point number, other text for a part of the name or address;
     * no query returns the first points by number.
     *
     * @param string $cityRef
     * @param string $serviceType Nova Poshta ServiceType, e.g. WarehousePostomat
     * @param string|null $query
     * @param ParcelInterface|null $parcel hides points where it does not fit
     * @param int $limit 1..50
     * @param int|null $storeId store whose language names are returned in
     * @return \Yu\NovaPoshta\Api\Data\WarehouseInterface[]
     */
    public function search(
        string $cityRef,
        string $serviceType,
        ?string $query = null,
        ?ParcelInterface $parcel = null,
        int $limit = 50,
        ?int $storeId = null
    ): array;
}
