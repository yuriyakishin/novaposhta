<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Carrier;

use Yu\NovaPoshtaApi\Enum\ServiceType;
use Yu\NovaPoshtaApi\Enum\WarehouseCategory;

/**
 * Shipping methods of the carrier; the values are the stored method codes.
 *
 * @api
 */
enum DeliveryMethod: string
{
    case Warehouse = 'novaposhta_to_warehouse';
    case Postomat = 'novaposhta_to_postomat';
    case Door = 'novaposhta_to_door';

    /**
     * Suffix of the per-method price settings, e.g. price_fix_warehouse.
     *
     * @return string
     */
    public function configSuffix(): string
    {
        return match ($this) {
            self::Warehouse => 'warehouse',
            self::Postomat => 'postomat',
            self::Door => 'door',
        };
    }

    /**
     * Setting that holds the method name shown to the customer.
     *
     * @return string
     */
    public function nameField(): string
    {
        return match ($this) {
            self::Warehouse => 'name_ww',
            self::Postomat => 'name_wp',
            self::Door => 'name_wd',
        };
    }

    /**
     * Service type when the parcel is handed in at a branch.
     *
     * @return ServiceType
     */
    public function serviceType(): ServiceType
    {
        return match ($this) {
            self::Warehouse => ServiceType::WarehouseWarehouse,
            self::Postomat => ServiceType::WarehousePostomat,
            self::Door => ServiceType::WarehouseDoors,
        };
    }

    /**
     * Point categories the customer picks from; empty for courier delivery.
     *
     * @return list<WarehouseCategory>
     */
    public function categories(): array
    {
        return match ($this) {
            self::Warehouse => [
                WarehouseCategory::Branch,
                WarehouseCategory::Store,
                WarehouseCategory::DropOff,
                WarehouseCategory::Fulfillment,
            ],
            self::Postomat => [WarehouseCategory::Postomat],
            self::Door => [],
        };
    }

    /**
     * Method by the recipient side of a service type, whatever the sender side is.
     *
     * @param string $serviceType
     * @return self|null
     */
    public static function fromServiceType(string $serviceType): ?self
    {
        if (ServiceType::tryFrom($serviceType) === null) {
            return null;
        }

        return match (true) {
            str_ends_with($serviceType, 'Warehouse') => self::Warehouse,
            str_ends_with($serviceType, 'Postomat') => self::Postomat,
            str_ends_with($serviceType, 'Doors') => self::Door,
            default => null,
        };
    }
}
