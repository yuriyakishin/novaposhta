<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

/**
 * City suggestions for the checkout: by the beginning of the name in either language.
 *
 * @api
 */
interface CitySearchInterface
{
    /**
     * Fewer than two characters return nothing; the biggest cities come first.
     *
     * @param string $query
     * @param int $limit 1..50
     * @return \Yu\NovaPoshta\Api\Data\CityInterface[] names in the language of the current store
     */
    public function search(string $query, int $limit = 20): array;
}
