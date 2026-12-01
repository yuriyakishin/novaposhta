<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Data;

use Magento\Framework\Api\AbstractSimpleObject;
use Yu\NovaPoshta\Api\Data\DeliveryInterface;

class Delivery extends AbstractSimpleObject implements DeliveryInterface
{
    /**
     * @inheritdoc
     */
    public function getServiceType(): ?string
    {
        return $this->stringOrNull(self::SERVICE_TYPE);
    }

    /**
     * @inheritdoc
     */
    public function setServiceType(?string $serviceType): self
    {
        return $this->setData(self::SERVICE_TYPE, $serviceType);
    }

    /**
     * @inheritdoc
     */
    public function getCityRef(): ?string
    {
        return $this->stringOrNull(self::CITY_REF);
    }

    /**
     * @inheritdoc
     */
    public function setCityRef(?string $cityRef): self
    {
        return $this->setData(self::CITY_REF, $cityRef);
    }

    /**
     * @inheritdoc
     */
    public function getWarehouseRef(): ?string
    {
        return $this->stringOrNull(self::WAREHOUSE_REF);
    }

    /**
     * @inheritdoc
     */
    public function setWarehouseRef(?string $warehouseRef): self
    {
        return $this->setData(self::WAREHOUSE_REF, $warehouseRef);
    }

    /**
     * @inheritdoc
     */
    public function getWarehouseName(): ?string
    {
        return $this->stringOrNull(self::WAREHOUSE_NAME);
    }

    /**
     * @inheritdoc
     */
    public function setWarehouseName(?string $warehouseName): self
    {
        return $this->setData(self::WAREHOUSE_NAME, $warehouseName);
    }

    /**
     * @inheritdoc
     */
    public function getStreetRef(): ?string
    {
        return $this->stringOrNull(self::STREET_REF);
    }

    /**
     * @inheritdoc
     */
    public function setStreetRef(?string $streetRef): self
    {
        return $this->setData(self::STREET_REF, $streetRef);
    }

    /**
     * @inheritdoc
     */
    public function getStreetName(): ?string
    {
        return $this->stringOrNull(self::STREET_NAME);
    }

    /**
     * @inheritdoc
     */
    public function setStreetName(?string $streetName): self
    {
        return $this->setData(self::STREET_NAME, $streetName);
    }

    /**
     * @inheritdoc
     */
    public function getHouse(): ?string
    {
        return $this->stringOrNull(self::HOUSE);
    }

    /**
     * @inheritdoc
     */
    public function setHouse(?string $house): self
    {
        return $this->setData(self::HOUSE, $house);
    }

    /**
     * @inheritdoc
     */
    public function getFlat(): ?string
    {
        return $this->stringOrNull(self::FLAT);
    }

    /**
     * @inheritdoc
     */
    public function setFlat(?string $flat): self
    {
        return $this->setData(self::FLAT, $flat);
    }

    /**
     * Read a value as string; empty means null.
     *
     * @param string $key
     * @return string|null
     */
    private function stringOrNull(string $key): ?string
    {
        $value = $this->_get($key);

        return $value === null || $value === '' ? null : (string)$value;
    }
}
