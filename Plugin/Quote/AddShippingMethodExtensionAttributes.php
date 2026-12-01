<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Plugin\Quote;

use Magento\Quote\Api\Data\ShippingMethodExtensionFactory;
use Magento\Quote\Api\Data\ShippingMethodInterface;
use Magento\Quote\Model\Cart\ShippingMethodConverter;
use Magento\Quote\Model\Quote\Address\Rate;
use Magento\Store\Model\StoreManagerInterface;
use Yu\NovaPoshta\Model\Carrier;
use Yu\NovaPoshta\Model\Delivery\AddressFields;

/**
 * Shows the Nova Poshta tariff and delivery date of a method to the storefront.
 */
class AddShippingMethodExtensionAttributes
{
    public function __construct(
        private readonly ShippingMethodExtensionFactory $extensionFactory,
        private readonly StoreManagerInterface $storeManager,
    ) {
    }

    /**
     * Add the Nova Poshta tariff and delivery date to the shipping method sent to the storefront.
     *
     * @param ShippingMethodConverter $subject
     * @param ShippingMethodInterface $result
     * @param Rate $rateModel
     * @param string $quoteCurrencyCode
     * @return ShippingMethodInterface
     */
    public function afterModelToDataObject(
        ShippingMethodConverter $subject,
        ShippingMethodInterface $result,
        $rateModel,
        $quoteCurrencyCode
    ): ShippingMethodInterface {
        if ($result->getCarrierCode() !== Carrier::CODE) {
            return $result;
        }
        $extension = $result->getExtensionAttributes() ?? $this->extensionFactory->create();

        $date = (string)$rateModel->getData(AddressFields::RATE_DELIVERY_DATE);
        $extension->setNovaposhtaDeliveryDate($date === '' ? null : substr($date, 0, 10));
        $cost = $rateModel->getData(AddressFields::RATE_CARRIER_COST);
        $extension->setNovaposhtaCarrierCost(
            is_numeric($cost)
                ? (float)$this->storeManager->getStore()->getBaseCurrency()->convert((float)$cost, $quoteCurrencyCode)
                : null
        );
        $result->setExtensionAttributes($extension);

        return $result;
    }
}
