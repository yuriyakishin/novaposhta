<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Quote\Total;

use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Total;
use Magento\Quote\Model\Quote\Address\Total\AbstractTotal;
use Yu\NovaPoshta\Model\Carrier;
use Yu\NovaPoshta\Model\Delivery\AddressFields;
use Yu\NovaPoshta\Model\Payment\CashOnDelivery;

/**
 * Keeps the Nova Poshta tariff of the chosen method in the address; removes delivery from the total
 * with cash on delivery, because the customer pays it to Nova Poshta on pickup.
 */
class NovaPoshtaShipping extends AbstractTotal
{
    public const CODE = 'novaposhta_shipping';

    public function __construct()
    {
        $this->setCode(self::CODE);
    }

    /**
     * @inheritdoc
     */
    public function collect(Quote $quote, ShippingAssignmentInterface $shippingAssignment, Total $total): self
    {
        parent::collect($quote, $shippingAssignment, $total);

        $shipping = $shippingAssignment->getShipping();
        $address = $shipping->getAddress();
        if (!$address instanceof Address
            || $address->getAddressType() !== Address::TYPE_SHIPPING
            || $shippingAssignment->getItems() === []
        ) {
            return $this;
        }
        $method = (string)$shipping->getMethod();
        if (!str_starts_with($method, Carrier::CODE . '_')) {
            $address->setData(AddressFields::CARRIER_COST, null);

            return $this;
        }
        $rate = $address->getShippingRateByCode($method);
        $address->setData(AddressFields::CARRIER_COST, $rate ? $rate->getData(AddressFields::RATE_CARRIER_COST) : null);

        if ($quote->getPayment()->getMethod() === CashOnDelivery::CODE) {
            $total->setTotalAmount('shipping', 0);
            $total->setBaseTotalAmount('shipping', 0);
            $total->setShippingAmount(0);
            $total->setBaseShippingAmount(0);
            // later collectors (shipping discount) read the address, not the total
            $address->setShippingAmount(0);
            $address->setBaseShippingAmount(0);
        }

        return $this;
    }
}
