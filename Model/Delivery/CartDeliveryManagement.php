<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Delivery;

use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Yu\NovaPoshta\Api\CartDeliveryManagementInterface;
use Yu\NovaPoshta\Api\Data\DeliveryInterface;

/**
 * Reads and stores the Nova Poshta delivery choice in the customer cart's shipping address.
 */
class CartDeliveryManagement implements CartDeliveryManagementInterface
{
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly DeliveryValidator $deliveryValidator,
        private readonly AddressWriter $addressWriter,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function get(int $cartId): ?DeliveryInterface
    {
        /** @var Quote $cart */
        $cart = $this->cartRepository->getActive($cartId);

        return $this->addressWriter->read($cart->getShippingAddress());
    }

    /**
     * @inheritdoc
     */
    public function set(int $cartId, DeliveryInterface $delivery): DeliveryInterface
    {
        /** @var Quote $cart */
        $cart = $this->cartRepository->getActive($cartId);
        $address = $cart->getShippingAddress();
        $valid = $this->deliveryValidator->validate($delivery, $cart, (string)$address->getCity());
        $this->addressWriter->apply($address, $valid, (int)$cart->getStoreId());
        $this->cartRepository->save($cart);

        return $valid;
    }
}
