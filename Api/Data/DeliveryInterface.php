<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api\Data;

/**
 * Customer's Nova Poshta choice: a point, or a street address for the courier.
 *
 * @api
 */
interface DeliveryInterface
{
    public const SERVICE_TYPE = 'service_type';
    public const CITY_REF = 'city_ref';
    public const WAREHOUSE_REF = 'warehouse_ref';
    public const WAREHOUSE_NAME = 'warehouse_name';
    public const STREET_REF = 'street_ref';
    public const STREET_NAME = 'street_name';
    public const HOUSE = 'house';
    public const FLAT = 'flat';

    /**
     * Get service type.
     *
     * @return string|null Nova Poshta ServiceType, e.g. WarehouseWarehouse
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
     * Get city Ref.
     *
     * @return string|null
     */
    public function getCityRef(): ?string;

    /**
     * Set city Ref.
     *
     * @param string|null $cityRef
     * @return $this
     */
    public function setCityRef(?string $cityRef): self;

    /**
     * Get warehouse Ref.
     *
     * @return string|null branch or parcel locker Ref
     */
    public function getWarehouseRef(): ?string;

    /**
     * Set warehouse Ref.
     *
     * @param string|null $warehouseRef
     * @return $this
     */
    public function setWarehouseRef(?string $warehouseRef): self;

    /**
     * Get warehouse name.
     *
     * @return string|null filled by the module from the directory
     */
    public function getWarehouseName(): ?string;

    /**
     * Set warehouse name.
     *
     * @param string|null $warehouseName
     * @return $this
     */
    public function setWarehouseName(?string $warehouseName): self;

    /**
     * Get street Ref.
     *
     * @return string|null empty when the street was typed by hand
     */
    public function getStreetRef(): ?string;

    /**
     * Set street Ref.
     *
     * @param string|null $streetRef
     * @return $this
     */
    public function setStreetRef(?string $streetRef): self;

    /**
     * Get street name.
     *
     * @return string|null
     */
    public function getStreetName(): ?string;

    /**
     * Set street name.
     *
     * @param string|null $streetName
     * @return $this
     */
    public function setStreetName(?string $streetName): self;

    /**
     * Get house.
     *
     * @return string|null
     */
    public function getHouse(): ?string;

    /**
     * Set house.
     *
     * @param string|null $house
     * @return $this
     */
    public function setHouse(?string $house): self;

    /**
     * Get flat.
     *
     * @return string|null
     */
    public function getFlat(): ?string;

    /**
     * Set flat.
     *
     * @param string|null $flat
     * @return $this
     */
    public function setFlat(?string $flat): self;
}
