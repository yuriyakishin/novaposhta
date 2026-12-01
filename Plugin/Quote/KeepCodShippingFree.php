<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Plugin\Quote;

use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Yu\NovaPoshta\Model\Carrier;
use Yu\NovaPoshta\Model\Payment\CashOnDelivery;

/**
 * Asking for rates writes the price of the chosen rate into the address after the totals were collected
 * (the GraphQL check before placing an order does this), so the order would get a delivery amount
 * that is not in its grand total. With cash on delivery the customer pays Nova Poshta, the amount stays zero.
 */
class KeepCodShippingFree
{
    /**
     * Keep shipping at zero with cash on delivery: the customer pays Nova Poshta on pickup.
     *
     * @param Address $subject
     * @param bool $result
     * @param AbstractItem|null $item
     * @return bool
     */
    public function afterRequestShippingRates(Address $subject, bool $result, ?AbstractItem $item = null): bool
    {
        $quote = $subject->getQuote();
        if ($item === null
            && $quote !== null
            && $subject->getAddressType() === Address::TYPE_SHIPPING
            && str_starts_with((string)$subject->getShippingMethod(), Carrier::CODE . '_')
            && $quote->getPayment()->getMethod() === CashOnDelivery::CODE
        ) {
            $subject->setShippingAmount(0);
            $subject->setBaseShippingAmount(0);
        }

        return $result;
    }
}
