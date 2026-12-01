<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Data;

use Magento\Framework\Api\AbstractSimpleObject;
use Yu\NovaPoshta\Api\Data\InternetDocumentRequestInterface;

class InternetDocumentRequest extends AbstractSimpleObject implements InternetDocumentRequestInterface
{
    /**
     * @inheritdoc
     */
    public function getWeight(): float
    {
        return (float)$this->_get('weight');
    }

    /**
     * @inheritdoc
     */
    public function setWeight(float $weight): self
    {
        return $this->setData('weight', $weight);
    }

    /**
     * @inheritdoc
     */
    public function getSeatsAmount(): int
    {
        return max(1, (int)$this->_get('seats_amount'));
    }

    /**
     * @inheritdoc
     */
    public function setSeatsAmount(int $seatsAmount): self
    {
        return $this->setData('seats_amount', $seatsAmount);
    }

    /**
     * @inheritdoc
     */
    public function getWidth(): ?int
    {
        return $this->intOrNull('width');
    }

    /**
     * @inheritdoc
     */
    public function setWidth(?int $width): self
    {
        return $this->setData('width', $width);
    }

    /**
     * @inheritdoc
     */
    public function getHeight(): ?int
    {
        return $this->intOrNull('height');
    }

    /**
     * @inheritdoc
     */
    public function setHeight(?int $height): self
    {
        return $this->setData('height', $height);
    }

    /**
     * @inheritdoc
     */
    public function getLength(): ?int
    {
        return $this->intOrNull('length');
    }

    /**
     * @inheritdoc
     */
    public function setLength(?int $length): self
    {
        return $this->setData('length', $length);
    }

    /**
     * @inheritdoc
     */
    public function getDeclaredCost(): float
    {
        return (float)$this->_get('declared_cost');
    }

    /**
     * @inheritdoc
     */
    public function setDeclaredCost(float $declaredCost): self
    {
        return $this->setData('declared_cost', $declaredCost);
    }

    /**
     * @inheritdoc
     */
    public function getDescription(): string
    {
        return (string)$this->_get('description');
    }

    /**
     * @inheritdoc
     */
    public function setDescription(string $description): self
    {
        return $this->setData('description', $description);
    }

    /**
     * @inheritdoc
     */
    public function getCargoType(): string
    {
        return (string)$this->_get('cargo_type');
    }

    /**
     * @inheritdoc
     */
    public function setCargoType(string $cargoType): self
    {
        return $this->setData('cargo_type', $cargoType);
    }

    /**
     * @inheritdoc
     */
    public function getPayerType(): string
    {
        return (string)$this->_get('payer_type');
    }

    /**
     * @inheritdoc
     */
    public function setPayerType(string $payerType): self
    {
        return $this->setData('payer_type', $payerType);
    }

    /**
     * @inheritdoc
     */
    public function getPaymentMethod(): string
    {
        return (string)$this->_get('payment_method');
    }

    /**
     * @inheritdoc
     */
    public function setPaymentMethod(string $paymentMethod): self
    {
        return $this->setData('payment_method', $paymentMethod);
    }

    /**
     * @inheritdoc
     */
    public function getCodAmount(): ?float
    {
        $value = $this->_get('cod_amount');

        return is_numeric($value) && (float)$value > 0 ? (float)$value : null;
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
    public function getSendDate(): string
    {
        return (string)$this->_get('send_date');
    }

    /**
     * @inheritdoc
     */
    public function setSendDate(string $sendDate): self
    {
        return $this->setData('send_date', $sendDate);
    }

    /**
     * @inheritdoc
     */
    public function isAdditional(): bool
    {
        return (bool)$this->_get('is_additional');
    }

    /**
     * @inheritdoc
     */
    public function setIsAdditional(bool $isAdditional): self
    {
        return $this->setData('is_additional', $isAdditional);
    }

    /**
     * Read a positive integer; anything else means null.
     *
     * @param string $key
     * @return int|null
     */
    private function intOrNull(string $key): ?int
    {
        $value = $this->_get($key);

        return is_numeric($value) && (int)$value > 0 ? (int)$value : null;
    }
}
