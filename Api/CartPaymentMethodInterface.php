<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

/**
 * Remembers the payment method picked at checkout so the totals show the right delivery amount;
 * the method's own data (card, PO number) is checked only when the order is placed.
 *
 * @api
 */
interface CartPaymentMethodInterface
{
    /**
     * Select a payment method for the cart and recollect totals.
     *
     * @param int $cartId
     * @param string $method payment method code available for the cart
     * @return bool
     * @throws \Magento\Framework\Exception\InputException the method is not available
     */
    public function set(int $cartId, string $method): bool;
}
