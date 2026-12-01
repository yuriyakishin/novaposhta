<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api\Data;

/**
 * Branch, parcel locker or pickup point from the local Nova Poshta directory.
 *
 * @api
 */
interface WarehouseInterface
{
    /**
     * Get ID.
     *
     * @return int|null changes on re-import, use the Ref to refer to a point
     */
    public function getId(): ?int;

    /**
     * Get Ref.
     *
     * @return string Nova Poshta Ref
     */
    public function getRef(): string;

    /**
     * Get city Ref.
     *
     * @return string
     */
    public function getCityRef(): string;

    /**
     * Get number.
     *
     * @return int|null
     */
    public function getNumber(): ?int;

    /**
     * Get category.
     *
     * @return string Branch, Postomat, DropOff or Fulfillment
     */
    public function getCategory(): string;

    /**
     * Get post machine type.
     *
     * @return string|null
     */
    public function getPostMachineType(): ?string;

    /**
     * Get name.
     *
     * @return string name in the store language
     */
    public function getName(): string;

    /**
     * Get address.
     *
     * @return string|null short address in the store language
     */
    public function getAddress(): ?string;

    /**
     * Get postcode.
     *
     * @return string|null five digits
     */
    public function getPostcode(): ?string;

    /**
     * Get max weight.
     *
     * @return float|null kg, null = no limit
     */
    public function getMaxWeight(): ?float;

    /**
     * Get max width.
     *
     * @return int|null cm
     */
    public function getMaxWidth(): ?int;

    /**
     * Get max height.
     *
     * @return int|null cm
     */
    public function getMaxHeight(): ?int;

    /**
     * Get max length.
     *
     * @return int|null cm
     */
    public function getMaxLength(): ?int;

    /**
     * Get max declared cost.
     *
     * @return float|null UAH, null = no limit
     */
    public function getMaxDeclaredCost(): ?float;

    /**
     * Whether the recipient can pay by card at the point.
     *
     * @return bool card payment at the point
     */
    public function hasPaymentAccess(): bool;

    /**
     * Get schedule.
     *
     * @return string|null JSON, day => hours
     */
    public function getSchedule(): ?string;

    /**
     * Get latitude.
     *
     * @return float|null
     */
    public function getLatitude(): ?float;

    /**
     * Get longitude.
     *
     * @return float|null
     */
    public function getLongitude(): ?float;

    /**
     * Whether customers can choose the point (working and not denied).
     *
     * @return bool a waybill can be created to this point
     */
    public function isSelectable(): bool;

    /**
     * Whether the parcel locker serves only residents of its building.
     *
     * @return bool parcel locker inside a residential building
     */
    public function isForResidentsOnly(): bool;

    /**
     * Get updated at.
     *
     * @return string|null UTC, Y-m-d H:i:s
     */
    public function getUpdatedAt(): ?string;
}
