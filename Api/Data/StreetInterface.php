<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api\Data;

/**
 * Street of a city, from the Nova Poshta API.
 *
 * @api
 */
interface StreetInterface
{
    /**
     * Get Ref.
     *
     * @return string Nova Poshta Ref
     */
    public function getRef(): string;

    /**
     * Get name.
     *
     * @return string type and name, e.g. "вул. Хрещатик"
     */
    public function getName(): string;

    /**
     * Get type.
     *
     * @return string|null e.g. Street, Lane
     */
    public function getType(): ?string;
}
