<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Delivery;

use Magento\Framework\Exception\InputException;
use Magento\Quote\Api\Data\CartInterface;
use Yu\NovaPoshta\Api\Data\DeliveryInterface;
use Yu\NovaPoshta\Api\Data\DeliveryInterfaceFactory;
use Yu\NovaPoshta\Api\ParcelResolverInterface;
use Yu\NovaPoshta\Api\WarehouseRepositoryInterface;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;
use Yu\NovaPoshta\Model\ResourceModel\CityLookup;
use Yu\NovaPoshta\Model\ResourceModel\WarehouseSelect;
use Yu\NovaPoshta\Model\Search\QueryNormalizer;

/**
 * Checks the customer's choice against the directory and the cart; one rule set for every storefront.
 */
class DeliveryValidator
{
    private const MAX_REF_LENGTH = 36;
    private const MAX_STREET_LENGTH = 255;
    private const MAX_HOUSE_LENGTH = 20;

    public function __construct(
        private readonly CityLookup $cityLookup,
        private readonly WarehouseSelect $warehouseSelect,
        private readonly WarehouseRepositoryInterface $warehouseRepository,
        private readonly ParcelResolverInterface $parcelResolver,
        private readonly DeliveryInterfaceFactory $deliveryFactory,
    ) {
    }

    /**
     * Check the customer choice against the directory and the cart parcel.
     *
     * @param DeliveryInterface $delivery
     * @param CartInterface $cart
     * @param string $addressCity city typed in the address, used when no city Ref came with the choice
     * @return DeliveryInterface a new object: city Ref resolved, point name filled in, unused fields empty
     * @throws InputException with a message for the customer
     */
    public function validate(DeliveryInterface $delivery, CartInterface $cart, string $addressCity): DeliveryInterface
    {
        $method = DeliveryMethod::fromServiceType((string)$delivery->getServiceType());
        if ($method === null) {
            throw new InputException(__('Choose a Nova Poshta delivery method.'));
        }
        $cityRef = $this->text($delivery->getCityRef(), self::MAX_REF_LENGTH)
            ?? $this->cityLookup->findRefByName($addressCity);
        if ($cityRef === null || !$this->cityLookup->isSelectable($cityRef)) {
            throw new InputException(__('Nova Poshta does not deliver to this city. Choose the city from the list.'));
        }

        $result = $this->deliveryFactory->create();
        $result->setServiceType($method->serviceType()->value);
        $result->setCityRef($cityRef);

        if ($method === DeliveryMethod::Door) {
            $street = $this->text($delivery->getStreetName(), self::MAX_STREET_LENGTH);
            $house = $this->text($delivery->getHouse(), self::MAX_HOUSE_LENGTH);
            if ($street === null || $house === null) {
                throw new InputException(__('Enter the street and house number for courier delivery.'));
            }
            $streetRef = $this->text($delivery->getStreetRef(), self::MAX_REF_LENGTH);
            $result->setStreetRef($streetRef !== null && QueryNormalizer::isRef($streetRef) ? $streetRef : null);
            $result->setStreetName($street);
            $result->setHouse($house);
            $result->setFlat($this->text($delivery->getFlat(), self::MAX_HOUSE_LENGTH));

            return $result;
        }

        $warehouseRef = $this->text($delivery->getWarehouseRef(), self::MAX_REF_LENGTH);
        if ($warehouseRef === null || !$this->warehouseSelect->isSelectable(
            $warehouseRef,
            $cityRef,
            $method->categories(),
            $this->parcelResolver->fromCart($cart)
        )) {
            throw new InputException(__('Choose a Nova Poshta point from the list for this city.'));
        }
        $result->setWarehouseRef($warehouseRef);
        $result->setWarehouseName(
            $this->warehouseRepository->getByRef($warehouseRef, (int)$cart->getStoreId())->getName()
        );

        return $result;
    }

    /**
     * Trim a customer value and cut it to the column length; empty means null.
     *
     * @param string|null $value
     * @param int $maxLength
     * @return string|null
     */
    private function text(?string $value, int $maxLength): ?string
    {
        $value = trim((string)$value);

        return $value === '' ? null : mb_substr($value, 0, $maxLength);
    }
}
