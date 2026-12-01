<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

/**
 * Guest version of CartPaymentMethodInterface.
 *
 * @api
 */
interface GuestCartPaymentMethodInterface
{
    /**
     * Select a payment method for the guest cart and recollect totals.
     *
     * @param string $cartId masked cart ID
     * @param string $method payment method code available for the cart
     * @return bool
     * @throws \Magento\Framework\Exception\InputException the method is not available
     */
    public function set(string $cartId, string $method): bool;
}
