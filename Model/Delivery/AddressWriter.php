<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Delivery;

use Magento\Framework\DataObject;
use Magento\Quote\Api\Data\AddressInterface;
use Yu\NovaPoshta\Api\CityRepositoryInterface;
use Yu\NovaPoshta\Api\Data\DeliveryInterface;
use Yu\NovaPoshta\Api\Data\DeliveryInterfaceFactory;
use Yu\NovaPoshta\Api\WarehouseRepositoryInterface;
use Yu\NovaPoshta\Model\Carrier;

/**
 * Stores a validated choice in a cart address and fills the standard address fields from it.
 */
class AddressWriter
{
    /**
     * Marks an address whose standard fields were filled from the choice in this request.
     */
    public const APPLIED_FLAG = 'yu_novaposhta_delivery_applied';

    public function __construct(
        private readonly CityRepositoryInterface $cityRepository,
        private readonly WarehouseRepositoryInterface $warehouseRepository,
        private readonly DeliveryInterfaceFactory $deliveryFactory,
    ) {
    }

    /**
     * Writes the choice into the custom columns, fills the standard address fields and sets collect_shipping_rates.
     *
     * @param AddressInterface&DataObject $address
     * @param DeliveryInterface $delivery
     * @param int|null $storeId
     * @return void
     */
    public function apply(AddressInterface&DataObject $address, DeliveryInterface $delivery, ?int $storeId = null): void
    {
        $address->setData(AddressFields::SERVICE_TYPE, $delivery->getServiceType());
        $address->setData(AddressFields::CITY_REF, $delivery->getCityRef());
        $address->setData(AddressFields::WAREHOUSE_REF, $delivery->getWarehouseRef());
        $address->setData(AddressFields::WAREHOUSE_NAME, $delivery->getWarehouseName());
        $address->setData(AddressFields::STREET_REF, $delivery->getStreetRef());
        $address->setData(AddressFields::STREET_NAME, $delivery->getStreetName());
        $address->setData(AddressFields::HOUSE, $delivery->getHouse());
        $address->setData(AddressFields::FLAT, $delivery->getFlat());

        $this->fillStandardFields($address, $storeId);
        $address->setData(self::APPLIED_FLAG, true);
        $address->setData('collect_shipping_rates', true);
    }

    /**
     * City, street, postcode and country from the stored choice.
     *
     * @param AddressInterface&DataObject $address
     * @param int|null $storeId
     * @return void
     */
    public function fillStandardFields(AddressInterface&DataObject $address, ?int $storeId = null): void
    {
        $cityRef = (string)$address->getData(AddressFields::CITY_REF);
        if ($cityRef === '') {
            return;
        }
        $address->setCountryId(Carrier::COUNTRY);
        $address->setCity($this->cityRepository->getByRef($cityRef, $storeId)->getName());
        $warehouseRef = (string)$address->getData(AddressFields::WAREHOUSE_REF);
        if ($warehouseRef !== '') {
            // the point is where the parcel goes, so the order shows it as the shipping street
            $warehouse = $this->warehouseRepository->getByRef($warehouseRef, $storeId);
            $address->setStreet([$warehouse->getName()]);
            if ($warehouse->getPostcode() !== null) {
                $address->setPostcode($warehouse->getPostcode());
            }

            return;
        }
        $street = [trim($address->getData(AddressFields::STREET_NAME) . ' ' . $address->getData(AddressFields::HOUSE))];
        $flat = (string)$address->getData(AddressFields::FLAT);
        if ($flat !== '') {
            $street[] = (string)__('apt. %1', $flat);
        }
        $address->setStreet($street);
    }

    /**
     * Removes all custom Nova Poshta columns from the address.
     *
     * @param AddressInterface&DataObject $address
     * @return void
     */
    public function clear(AddressInterface&DataObject $address): void
    {
        foreach (AddressFields::ALL as $column) {
            $address->setData($column, null);
        }
    }

    /**
     * Works for cart and order addresses: both keep the choice in the same columns.
     *
     * @param DataObject $address
     * @return DeliveryInterface|null
     */
    public function read(DataObject $address): ?DeliveryInterface
    {
        if ($address->getData(AddressFields::SERVICE_TYPE) === null) {
            return null;
        }
        $delivery = $this->deliveryFactory->create();
        foreach (AddressFields::DELIVERY_MAP as $key => $column) {
            $value = $address->getData($column);
            $delivery->setData($key, $value === null ? null : (string)$value);
        }

        return $delivery;
    }
}
