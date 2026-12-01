<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api\Data;

/**
 * Waybill parameters the manager can change before creating it.
 *
 * @api
 */
interface InternetDocumentRequestInterface
{
    /**
     * Get weight.
     *
     * @return float kg
     */
    public function getWeight(): float;

    /**
     * Set weight.
     *
     * @param float $weight
     * @return $this
     */
    public function setWeight(float $weight): self;

    /**
     * Get seats amount.
     *
     * @return int
     */
    public function getSeatsAmount(): int;

    /**
     * Set seats amount.
     *
     * @param int $seatsAmount
     * @return $this
     */
    public function setSeatsAmount(int $seatsAmount): self;

    /**
     * Get width.
     *
     * @return int|null cm
     */
    public function getWidth(): ?int;

    /**
     * Set width.
     *
     * @param int|null $width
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
     * @param int|null $height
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
     * @param int|null $length
     * @return $this
     */
    public function setLength(?int $length): self;

    /**
     * Get declared cost.
     *
     * @return float UAH
     */
    public function getDeclaredCost(): float;

    /**
     * Set declared cost.
     *
     * @param float $declaredCost
     * @return $this
     */
    public function setDeclaredCost(float $declaredCost): self;

    /**
     * Get description.
     *
     * @return string
     */
    public function getDescription(): string;

    /**
     * Set description.
     *
     * @param string $description
     * @return $this
     */
    public function setDescription(string $description): self;

    /**
     * Get cargo type.
     *
     * @return string Nova Poshta CargoType
     */
    public function getCargoType(): string;

    /**
     * Set cargo type.
     *
     * @param string $cargoType
     * @return $this
     */
    public function setCargoType(string $cargoType): self;

    /**
     * Get payer type.
     *
     * @return string Sender or Recipient
     */
    public function getPayerType(): string;

    /**
     * Set payer type.
     *
     * @param string $payerType
     * @return $this
     */
    public function setPayerType(string $payerType): self;

    /**
     * Get payment method.
     *
     * @return string Cash or NonCash
     */
    public function getPaymentMethod(): string;

    /**
     * Set payment method.
     *
     * @param string $paymentMethod
     * @return $this
     */
    public function setPaymentMethod(string $paymentMethod): self;

    /**
     * Get COD amount.
     *
     * @return float|null cash on delivery, UAH; null — none
     */
    public function getCodAmount(): ?float;

    /**
     * Set COD amount.
     *
     * @param float|null $codAmount
     * @return $this
     */
    public function setCodAmount(?float $codAmount): self;

    /**
     * Get send date.
     *
     * @return string Y-m-d
     */
    public function getSendDate(): string;

    /**
     * Set send date.
     *
     * @param string $sendDate Y-m-d
     * @return $this
     */
    public function setSendDate(string $sendDate): self;

    /**
     * Whether this is one more parcel for an order that already has a waybill.
     *
     * @return bool the order already has a waybill and this is one more parcel
     */
    public function isAdditional(): bool;

    /**
     * Set is additional.
     *
     * @param bool $isAdditional
     * @return $this
     */
    public function setIsAdditional(bool $isAdditional): self;
}
