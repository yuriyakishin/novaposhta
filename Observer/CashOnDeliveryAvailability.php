<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Payment\Model\MethodInterface;
use Magento\Quote\Model\Quote;
use Yu\NovaPoshta\Model\Carrier;
use Yu\NovaPoshta\Model\Payment\CashOnDelivery;

/**
 * Offers cash on delivery only when the cart ships with Nova Poshta.
 */
class CashOnDeliveryAvailability implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer): void
    {
        $method = $observer->getData('method_instance');
        if (!$method instanceof MethodInterface || $method->getCode() !== CashOnDelivery::CODE) {
            return;
        }
        $result = $observer->getData('result');
        $quote = $observer->getData('quote');
        if (!$result instanceof DataObject) {
            return;
        }
        if (!$quote instanceof Quote
            || $quote->isVirtual()
            || !str_starts_with((string)$quote->getShippingAddress()->getShippingMethod(), Carrier::CODE . '_')
        ) {
            $result->setData('is_available', false);
        }
    }
}
