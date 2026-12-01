<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model;

use Magento\Framework\Model\AbstractModel;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterface;
use Yu\NovaPoshta\Model\ResourceModel\InternetDocument as InternetDocumentResource;

class InternetDocument extends AbstractModel implements InternetDocumentInterface
{
    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(InternetDocumentResource::class);
    }

    /**
     * @inheritdoc
     */
    public function getId(): ?int
    {
        $id = $this->getData('entity_id');

        return $id === null ? null : (int)$id;
    }

    /**
     * @inheritdoc
     */
    public function getOrderId(): int
    {
        return (int)$this->getData('order_id');
    }

    /**
     * @inheritdoc
     */
    public function setOrderId(int $orderId): self
    {
        return $this->setData('order_id', $orderId);
    }

    /**
     * @inheritdoc
     */
    public function getShipmentId(): ?int
    {
        $id = $this->getData('shipment_id');

        return $id === null ? null : (int)$id;
    }

    /**
     * @inheritdoc
     */
    public function setShipmentId(?int $shipmentId): self
    {
        return $this->setData('shipment_id', $shipmentId);
    }

    /**
     * @inheritdoc
     */
    public function getRef(): string
    {
        return (string)$this->getData('ttn_ref');
    }

    /**
     * @inheritdoc
     */
    public function setRef(string $ref): self
    {
        return $this->setData('ttn_ref', $ref);
    }

    /**
     * @inheritdoc
     */
    public function getNumber(): string
    {
        return (string)$this->getData('ttn_number');
    }

    /**
     * @inheritdoc
     */
    public function setNumber(string $number): self
    {
        return $this->setData('ttn_number', $number);
    }

    /**
     * @inheritdoc
     */
    public function getServiceType(): ?string
    {
        $value = $this->getData('service_type');

        return $value === null || $value === '' ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setServiceType(?string $serviceType): self
    {
        return $this->setData('service_type', $serviceType);
    }

    /**
     * @inheritdoc
     */
    public function getCost(): ?float
    {
        $value = $this->getData('cost');

        return is_numeric($value) ? (float)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setCost(?float $cost): self
    {
        return $this->setData('cost', $cost);
    }

    /**
     * @inheritdoc
     */
    public function getCodAmount(): ?float
    {
        $value = $this->getData('cod_amount');

        return is_numeric($value) ? (float)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setCodAmount(?float $codAmount): self
    {
        return $this->setData('cod_amount', $codAmount);
    }

    /**
     * @inheritdoc
     */
    public function getEstimatedDeliveryDate(): ?string
    {
        $value = $this->getData('estimated_delivery_date');

        return $value === null || $value === '' ? null : substr((string)$value, 0, 10);
    }

    /**
     * @inheritdoc
     */
    public function setEstimatedDeliveryDate(?string $date): self
    {
        return $this->setData('estimated_delivery_date', $date);
    }

    /**
     * @inheritdoc
     */
    public function getStatusCode(): ?int
    {
        $value = $this->getData('status_code');

        return $value === null ? null : (int)$value;
    }

    /**
     * @inheritdoc
     */
    public function setStatusCode(?int $statusCode): self
    {
        return $this->setData('status_code', $statusCode);
    }

    /**
     * @inheritdoc
     */
    public function getStatusText(): ?string
    {
        $value = $this->getData('status_text');

        return $value === null || $value === '' ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setStatusText(?string $statusText): self
    {
        return $this->setData('status_text', $statusText);
    }

    /**
     * @inheritdoc
     */
    public function getStatusUpdatedAt(): ?string
    {
        $value = $this->getData('status_updated_at');

        return $value === null || $value === '' ? null : (string)$value;
    }

    /**
     * @inheritdoc
     */
    public function setStatusUpdatedAt(?string $statusUpdatedAt): self
    {
        return $this->setData('status_updated_at', $statusUpdatedAt);
    }

    /**
     * @inheritdoc
     */
    public function isFinal(): bool
    {
        return (bool)$this->getData('is_final');
    }

    /**
     * @inheritdoc
     */
    public function setIsFinal(bool $isFinal): self
    {
        return $this->setData('is_final', (int)$isFinal);
    }

    /**
     * @inheritdoc
     */
    public function getCreatedAt(): ?string
    {
        $value = $this->getData('created_at');

        return $value === null || $value === '' ? null : (string)$value;
    }
}
