<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Sales\Api\Data\OrderInterface;
use Yu\NovaPoshta\Api\Data\ParcelInterface;

/**
 * Builds the parcel from what is being bought; weight in kg, never zero.
 */
interface ParcelResolverInterface
{
    /**
     * Parcel weight, cost and size of the cart items.
     *
     * @param CartInterface $cart
     * @return ParcelInterface
     */
    public function fromCart(CartInterface $cart): ParcelInterface;

    /**
     * Parcel weight, cost and size of the rate request items.
     *
     * @param RateRequest $request
     * @return ParcelInterface
     */
    public function fromRateRequest(RateRequest $request): ParcelInterface;

    /**
     * Parcel weight, cost and size of the order items.
     *
     * @param OrderInterface $order
     * @return ParcelInterface
     */
    public function fromOrder(OrderInterface $order): ParcelInterface;
}
