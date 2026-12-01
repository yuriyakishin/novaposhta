<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

/**
 * Street suggestions for courier delivery, asked from the Nova Poshta API and cached for a day.
 *
 * @api
 */
interface StreetSearchInterface
{
    /**
     * Fewer than two characters or an API failure return nothing; the customer can type the street by hand.
     *
     * @param string $cityRef
     * @param string $query beginning of a word of the street name
     * @param int $limit 1..50
     * @return \Yu\NovaPoshta\Api\Data\StreetInterface[]
     */
    public function search(string $cityRef, string $query, int $limit = 20): array;
}
