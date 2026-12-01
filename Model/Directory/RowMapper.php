<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Directory;

use Yu\NovaPoshtaApi\Model\City;
use Yu\NovaPoshtaApi\Model\Warehouse;

/**
 * Turns API models into directory table rows; every row of a kind has the same keys.
 */
class RowMapper
{
    /**
     * Table row of a city from the API.
     *
     * @param City $city
     * @param string $updatedAt
     * @return array<string, mixed>|null null when the row cannot be stored
     */
    public function mapCity(City $city, string $updatedAt): ?array
    {
        if ($city->Ref === null || $city->Description === null) {
            return null;
        }

        return [
            'ref' => (string)$city->Ref,
            'name_ua' => $this->cut((string)$city->Description, 100),
            'name_ru' => $this->cutNullable($city->DescriptionRu, 100),
            'type_ua' => $this->cutNullable($city->SettlementTypeDescription, 50),
            'type_ru' => $this->cutNullable($city->SettlementTypeDescriptionRu, 50),
            'area_ref' => $city->Area === null ? null : (string)$city->Area,
            'area_ua' => $this->cutNullable($city->AreaDescription, 100),
            'area_ru' => $this->cutNullable($city->AreaDescriptionRu, 100),
            'np_city_id' => $city->CityID === null ? null : (int)$city->CityID,
            'updated_at' => $updatedAt,
        ];
    }

    /**
     * Table row of a point from the API.
     *
     * @param Warehouse $warehouse
     * @param string $updatedAt
     * @return array<string, mixed>|null null when the row cannot be stored
     */
    public function mapWarehouse(Warehouse $warehouse, string $updatedAt): ?array
    {
        if ($warehouse->Ref === null || $warehouse->CityRef === null) {
            return null;
        }
        $limits = $warehouse->ReceivingLimitationsOnDimensions;

        return [
            'ref' => (string)$warehouse->Ref,
            'city_ref' => (string)$warehouse->CityRef,
            'number' => $warehouse->Number === null ? null : (int)$warehouse->Number,
            'category' => $this->cut((string)$warehouse->CategoryOfWarehouse, 32),
            'type_ref' => $this->cutNullable($warehouse->TypeOfWarehouse, 36),
            'post_machine_type' => $this->cutNullable($warehouse->PostMachineType, 32),
            'status' => $this->cut((string)$warehouse->WarehouseStatus, 32),
            'deny_to_select' => $this->flag($warehouse->DenyToSelect),
            'name_ua' => $this->cut((string)$warehouse->Description, 255),
            'name_ru' => $this->cutNullable($warehouse->DescriptionRu, 255),
            'address_ua' => $this->cutNullable($warehouse->ShortAddress, 255),
            'address_ru' => $this->cutNullable($warehouse->ShortAddressRu, 255),
            'postcode' => $warehouse->getPostalCode(),
            'max_weight_total' => $this->decimal($warehouse->TotalMaxWeightAllowed),
            'max_weight_place' => $this->decimal($warehouse->PlaceMaxWeightAllowed),
            'max_width' => $this->dimension($limits, 'Width'),
            'max_height' => $this->dimension($limits, 'Height'),
            'max_length' => $this->dimension($limits, 'Length'),
            'max_declared_cost' => $this->decimal($warehouse->MaxDeclaredCost),
            'payment_access' => $this->flag($warehouse->PaymentAccess),
            'can_get_money_transfer' => $this->flag($warehouse->CanGetMoneyTransfer),
            'schedule' => $warehouse->Schedule === null
                ? null
                : json_encode($warehouse->Schedule, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'latitude' => $warehouse->Latitude,
            'longitude' => $warehouse->Longitude,
            'updated_at' => $updatedAt,
        ];
    }

    /**
     * Convert an API flag ("1", 1, true) to 0/1.
     *
     * @param mixed $value
     * @return int
     */
    private function flag(mixed $value): int
    {
        return (int)($value === true || $value === 1 || $value === '1');
    }

    /**
     * Convert an API number to float; empty means null.
     *
     * @param mixed $value
     * @return float|null
     */
    private function decimal(mixed $value): ?float
    {
        return $value === null || $value === '' ? null : (float)$value;
    }

    /**
     * Read one size limit of a point; missing means null.
     *
     * @param mixed $limits
     * @param string $key
     * @return int|null
     */
    private function dimension(mixed $limits, string $key): ?int
    {
        return is_array($limits) && isset($limits[$key]) ? (int)$limits[$key] : null;
    }

    /**
     * Cut a value to the column length.
     *
     * @param string $value
     * @param int $length
     * @return string
     */
    private function cut(string $value, int $length): string
    {
        return mb_substr($value, 0, $length);
    }

    /**
     * Cut a value to the column length, keeping null.
     *
     * @param mixed $value
     * @param int $length
     * @return string|null
     */
    private function cutNullable(mixed $value, int $length): ?string
    {
        return $value === null ? null : mb_substr((string)$value, 0, $length);
    }
}
