<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Data;

use Yu\NovaPoshta\Api\Data\ParcelInterface;

class Parcel implements ParcelInterface
{
    private float $weight = 0.0;
    private float $declaredCost = 0.0;
    private ?int $width = null;
    private ?int $height = null;
    private ?int $length = null;

    /**
     * @inheritdoc
     */
    public function getWeight(): float
    {
        return $this->weight;
    }

    /**
     * @inheritdoc
     */
    public function setWeight(float $weight): self
    {
        $this->weight = $weight;

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function getDeclaredCost(): float
    {
        return $this->declaredCost;
    }

    /**
     * @inheritdoc
     */
    public function setDeclaredCost(float $declaredCost): self
    {
        $this->declaredCost = $declaredCost;

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function getWidth(): ?int
    {
        return $this->width;
    }

    /**
     * @inheritdoc
     */
    public function setWidth(?int $width): self
    {
        $this->width = $width;

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function getHeight(): ?int
    {
        return $this->height;
    }

    /**
     * @inheritdoc
     */
    public function setHeight(?int $height): self
    {
        $this->height = $height;

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function getLength(): ?int
    {
        return $this->length;
    }

    /**
     * @inheritdoc
     */
    public function setLength(?int $length): self
    {
        $this->length = $length;

        return $this;
    }
}
