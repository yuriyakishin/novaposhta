<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Plugin\Quote;

use Magento\Quote\Model\Quote\Address\Rate;
use Magento\Quote\Model\Quote\Address\RateResult\AbstractResult;
use Magento\Quote\Model\Quote\Address\RateResult\Method;
use Yu\NovaPoshta\Model\Carrier;
use Yu\NovaPoshta\Model\Delivery\AddressFields;

/**
 * Keeps the Nova Poshta tariff and delivery date of a method in the cart rate.
 */
class CopyRateData
{
    /**
     * Copy the Nova Poshta tariff and delivery date from the carrier result to the quote rate.
     *
     * @param Rate $subject
     * @param Rate $result
     * @param AbstractResult $rate
     * @return Rate
     */
    public function afterImportShippingRate(Rate $subject, Rate $result, AbstractResult $rate): Rate
    {
        if ($rate instanceof Method && $rate->getData('carrier') === Carrier::CODE) {
            $result->setData(AddressFields::RATE_CARRIER_COST, $rate->getData(AddressFields::RATE_CARRIER_COST));
            $result->setData(AddressFields::RATE_DELIVERY_DATE, $rate->getData(AddressFields::RATE_DELIVERY_DATE));
        }

        return $result;
    }
}
