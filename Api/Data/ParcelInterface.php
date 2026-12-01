<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api\Data;

/**
 * What is shipped: weight, declared value and, when known, the box size.
 *
 * @api
 */
interface ParcelInterface
{
    /**
     * Get weight.
     *
     * @return float kg, always above zero
     */
    public function getWeight(): float;

    /**
     * Set weight.
     *
     * @param float $weight kg
     * @return $this
     */
    public function setWeight(float $weight): self;

    /**
     * Get declared cost.
     *
     * @return float goods total after discounts, base currency
     */
    public function getDeclaredCost(): float;

    /**
     * Set declared cost.
     *
     * @param float $declaredCost base currency
     * @return $this
     */
    public function setDeclaredCost(float $declaredCost): self;

    /**
     * Get width.
     *
     * @return int|null cm
     */
    public function getWidth(): ?int;

    /**
     * Set width.
     *
     * @param int|null $width cm
     * @return $this
     */
    public function setWidth(?int $width): self;

    /**
     * Get height.
     *
     * @return int|null cm
     */
    public function getHeight(): ?int;

    /**
     * Set height.
     *
     * @param int|null $height cm
     * @return $this
     */
    public function setHeight(?int $height): self;

    /**
     * Get length.
     *
     * @return int|null cm
     */
    public function getLength(): ?int;

    /**
     * Set length.
     *
     * @param int|null $length cm
     * @return $this
     */
    public function setLength(?int $length): self;
}
