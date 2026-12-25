<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Yu\NovaPoshta\Api\ParcelResolverInterface;
use Yu\NovaPoshta\Model\Carrier;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;
use Yu\NovaPoshta\Model\Delivery\AddressFields;
use Yu\NovaPoshta\Model\ResourceModel\CityLookup;
use Yu\NovaPoshta\Model\ResourceModel\WarehouseSelect;

/**
 * The cart may change after the shipping step: when the order is placed the choice must still be in the city
 * of the address, and the chosen point must still take the parcel.
 */
class ValidateDeliveryBeforeOrder implements ObserverInterface
{
    public function __construct(
        private readonly WarehouseSelect $warehouseSelect,
        private readonly ParcelResolverInterface $parcelResolver,
        private readonly CityLookup $cityLookup,
    ) {
    }

    /**
     * Stop the order when the Nova Poshta choice is missing, outdated or belongs to another method.
     *
     * @param Observer $observer
     * @return void
     * @throws LocalizedException
     */
    public function execute(Observer $observer): void
    {
        $quote = $observer->getData('quote');
        if (!$quote instanceof Quote || $quote->isVirtual()) {
            return;
        }
        $address = $quote->getShippingAddress();
        $shippingMethod = (string)$address->getShippingMethod();
        $prefix = Carrier::CODE . '_';
        if (!str_starts_with($shippingMethod, $prefix)) {
            return;
        }
        $selected = DeliveryMethod::tryFrom(substr($shippingMethod, strlen($prefix)));
        $method = DeliveryMethod::fromServiceType((string)$address->getData(AddressFields::SERVICE_TYPE));
        if ($method === null || $method !== $selected) {
            throw new LocalizedException(__('Choose the Nova Poshta delivery again on the shipping step.'));
        }
        $cityRef = (string)$address->getData(AddressFields::CITY_REF);
        if (!$this->cityLookup->hasName($cityRef, (string)$address->getCity())) {
            throw new LocalizedException(
                __('The city in the address has changed. Choose the Nova Poshta delivery again.')
            );
        }
        if ($method === DeliveryMethod::Door) {
            return;
        }
        if (!$this->warehouseSelect->isSelectable(
            (string)$address->getData(AddressFields::WAREHOUSE_REF),
            $cityRef,
            $method->categories(),
            $this->parcelResolver->fromCart($quote)
        )) {
            throw new LocalizedException(__(
                'The chosen Nova Poshta point no longer takes this parcel. Choose another point on the shipping step.'
            ));
        }
    }
}
