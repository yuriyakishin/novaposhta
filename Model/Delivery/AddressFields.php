<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Delivery;

use Yu\NovaPoshta\Api\Data\DeliveryInterface;

/**
 * Column names of the customer's choice in quote_address, sales_order_address and quote_shipping_rate.
 */
class AddressFields
{
    public const SERVICE_TYPE = 'novaposhta_service_type';
    public const CITY_REF = 'novaposhta_city_ref';
    public const WAREHOUSE_REF = 'novaposhta_warehouse_ref';
    public const WAREHOUSE_NAME = 'novaposhta_warehouse_name';
    public const STREET_REF = 'novaposhta_street_ref';
    public const STREET_NAME = 'novaposhta_street_name';
    public const HOUSE = 'novaposhta_house';
    public const FLAT = 'novaposhta_flat';
    public const CARRIER_COST = 'novaposhta_carrier_cost';

    public const RATE_CARRIER_COST = 'novaposhta_carrier_cost';
    public const RATE_DELIVERY_DATE = 'novaposhta_delivery_date';

    /**
     * DeliveryInterface key => address column.
     */
    public const DELIVERY_MAP = [
        DeliveryInterface::SERVICE_TYPE => self::SERVICE_TYPE,
        DeliveryInterface::CITY_REF => self::CITY_REF,
        DeliveryInterface::WAREHOUSE_REF => self::WAREHOUSE_REF,
        DeliveryInterface::WAREHOUSE_NAME => self::WAREHOUSE_NAME,
        DeliveryInterface::STREET_REF => self::STREET_REF,
        DeliveryInterface::STREET_NAME => self::STREET_NAME,
        DeliveryInterface::HOUSE => self::HOUSE,
        DeliveryInterface::FLAT => self::FLAT,
    ];

    public const ALL = [
        self::SERVICE_TYPE,
        self::CITY_REF,
        self::WAREHOUSE_REF,
        self::WAREHOUSE_NAME,
        self::STREET_REF,
        self::STREET_NAME,
        self::HOUSE,
        self::FLAT,
        self::CARRIER_COST,
    ];
}
