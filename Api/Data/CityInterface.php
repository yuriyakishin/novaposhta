<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api\Data;

/**
 * City from the local Nova Poshta directory.
 *
 * @api
 */
interface CityInterface
{
    /**
     * Get ID.
     *
     * @return int|null changes on re-import, use the Ref to refer to a city
     */
    public function getId(): ?int;

    /**
     * Get Ref.
     *
     * @return string Nova Poshta Ref
     */
    public function getRef(): string;

    /**
     * Get name.
     *
     * @return string name in the store language
     */
    public function getName(): string;

    /**
     * Get name ua.
     *
     * @return string
     */
    public function getNameUa(): string;

    /**
     * Get name ru.
     *
     * @return string|null
     */
    public function getNameRu(): ?string;

    /**
     * Get type.
     *
     * @return string|null settlement type in the store language
     */
    public function getType(): ?string;

    /**
     * Get area Ref.
     *
     * @return string|null
     */
    public function getAreaRef(): ?string;

    /**
     * Get area.
     *
     * @return string|null region in the store language
     */
    public function getArea(): ?string;

    /**
     * Get warehouse count.
     *
     * @return int selectable points in the city
     */
    public function getWarehouseCount(): int;

    /**
     * Get updated at.
     *
     * @return string|null UTC, Y-m-d H:i:s
     */
    public function getUpdatedAt(): ?string;
}
