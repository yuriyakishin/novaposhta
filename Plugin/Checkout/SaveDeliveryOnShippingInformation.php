<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Plugin\Checkout;

use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Checkout\Api\ShippingInformationManagementInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\InputException;
use Magento\Quote\Api\CartRepositoryInterface;
use Yu\NovaPoshta\Api\Data\DeliveryInterfaceFactory;
use Yu\NovaPoshta\Model\Carrier;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;
use Yu\NovaPoshta\Model\Delivery\AddressWriter;
use Yu\NovaPoshta\Model\Delivery\DeliveryValidator;
use Yu\NovaPoshta\Model\ResourceModel\CityLookup;

/**
 * Validates the Nova Poshta choice sent with the shipping address and stores it in that address.
 */
class SaveDeliveryOnShippingInformation
{
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly DeliveryValidator $deliveryValidator,
        private readonly AddressWriter $addressWriter,
        private readonly DeliveryInterfaceFactory $deliveryFactory,
        private readonly CityLookup $cityLookup,
    ) {
    }

    /**
     * Validate and store the delivery choice sent with the shipping information.
     *
     * @param ShippingInformationManagementInterface $subject
     * @param int|string $cartId
     * @param ShippingInformationInterface $addressInformation
     * @return null keeps the original arguments, the address object is changed in place
     * @throws InputException
     */
    public function beforeSaveAddressInformation(
        ShippingInformationManagementInterface $subject,
        $cartId,
        ShippingInformationInterface $addressInformation
    ): ?array {
        $address = $addressInformation->getShippingAddress();
        if (!$address instanceof DataObject) {
            return null;
        }
        if ($addressInformation->getShippingCarrierCode() !== Carrier::CODE) {
            $this->addressWriter->clear($address);

            return null;
        }
        $method = DeliveryMethod::tryFrom((string)$addressInformation->getShippingMethodCode());
        if ($method === null) {
            throw new InputException(__('Choose a Nova Poshta delivery method.'));
        }

        // GraphQL and other storefronts store the choice first and then send the cart's own address
        $delivery = $address->getExtensionAttributes()?->getNovaposhtaDelivery();
        if ($delivery === null) {
            $delivery = $this->addressWriter->read($address) ?? $this->deliveryFactory->create();
            // the stored city Ref would otherwise overwrite a city the customer entered later
            $cityRef = (string)$delivery->getCityRef();
            if ($cityRef !== '' && !$this->cityLookup->hasName($cityRef, (string)$address->getCity())) {
                throw new InputException(
                    __('The city in the address has changed. Choose the Nova Poshta delivery again.')
                );
            }
        }
        // the method decides the service type, not what the browser sent
        $delivery->setServiceType($method->serviceType()->value);
        $cart = $this->cartRepository->getActive((int)$cartId);
        $valid = $this->deliveryValidator->validate($delivery, $cart, (string)$address->getCity());
        $this->addressWriter->apply($address, $valid, (int)$cart->getStoreId());
        if ($method !== DeliveryMethod::Door) {
            // the street now names the point; it must not become the customer's home address
            $address->setData('save_in_address_book', 0);
        }

        return null;
    }
}
