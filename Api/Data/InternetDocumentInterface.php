<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api\Data;

/**
 * Nova Poshta waybill (ТТН) of an order.
 *
 * @api
 */
interface InternetDocumentInterface
{
    /**
     * Get ID.
     *
     * @return int|null
     */
    public function getId(): ?int;

    /**
     * Get order ID.
     *
     * @return int
     */
    public function getOrderId(): int;

    /**
     * Set order ID.
     *
     * @param int $orderId
     * @return $this
     */
    public function setOrderId(int $orderId): self;

    /**
     * Get shipment ID.
     *
     * @return int|null Magento shipment that carries the tracking number
     */
    public function getShipmentId(): ?int;

    /**
     * Set shipment ID.
     *
     * @param int|null $shipmentId
     * @return $this
     */
    public function setShipmentId(?int $shipmentId): self;

    /**
     * Get Ref.
     *
     * @return string Nova Poshta Ref, used to print and delete
     */
    public function getRef(): string;

    /**
     * Set Ref.
     *
     * @param string $ref
     * @return $this
     */
    public function setRef(string $ref): self;

    /**
     * Get number.
     *
     * @return string waybill number shown to the customer
     */
    public function getNumber(): string;

    /**
     * Set number.
     *
     * @param string $number
     * @return $this
     */
    public function setNumber(string $number): self;

    /**
     * Get service type.
     *
     * @return string|null
     */
    public function getServiceType(): ?string;

    /**
     * Set service type.
     *
     * @param string|null $serviceType
     * @return $this
     */
    public function setServiceType(?string $serviceType): self;

    /**
     * Get cost.
     *
     * @return float|null delivery cost by Nova Poshta, UAH
     */
    public function getCost(): ?float;

    /**
     * Set cost.
     *
     * @param float|null $cost
     * @return $this
     */
    public function setCost(?float $cost): self;

    /**
     * Get COD amount.
     *
     * @return float|null cash on delivery amount, UAH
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
     * Get estimated delivery date.
     *
     * @return string|null Y-m-d
     */
    public function getEstimatedDeliveryDate(): ?string;

    /**
     * Set estimated delivery date.
     *
     * @param string|null $date Y-m-d
     * @return $this
     */
    public function setEstimatedDeliveryDate(?string $date): self;

    /**
     * Get status code.
     *
     * @return int|null Nova Poshta tracking status code
     */
    public function getStatusCode(): ?int;

    /**
     * Set status code.
     *
     * @param int|null $statusCode
     * @return $this
     */
    public function setStatusCode(?int $statusCode): self;

    /**
     * Get status text.
     *
     * @return string|null
     */
    public function getStatusText(): ?string;

    /**
     * Set status text.
     *
     * @param string|null $statusText
     * @return $this
     */
    public function setStatusText(?string $statusText): self;

    /**
     * Get status updated at.
     *
     * @return string|null UTC, Y-m-d H:i:s
     */
    public function getStatusUpdatedAt(): ?string;

    /**
     * Set status updated at.
     *
     * @param string|null $statusUpdatedAt UTC, Y-m-d H:i:s
     * @return $this
     */
    public function setStatusUpdatedAt(?string $statusUpdatedAt): self;

    /**
     * Whether tracking has finished.
     *
     * @return bool tracking has finished (delivered, returned, lost, deleted)
     */
    public function isFinal(): bool;

    /**
     * Set is final.
     *
     * @param bool $isFinal
     * @return $this
     */
    public function setIsFinal(bool $isFinal): self;

    /**
     * Get created at.
     *
     * @return string|null UTC, Y-m-d H:i:s
     */
    public function getCreatedAt(): ?string;
}
