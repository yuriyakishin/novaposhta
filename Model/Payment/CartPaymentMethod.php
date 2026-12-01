<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Payment;

use Magento\Framework\Exception\InputException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\PaymentMethodManagementInterface;
use Magento\Quote\Model\Quote;
use Yu\NovaPoshta\Api\CartPaymentMethodInterface;

/**
 * Sets the payment method on a customer cart so the totals collector knows whether COD is active.
 */
class CartPaymentMethod implements CartPaymentMethodInterface
{
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly PaymentMethodManagementInterface $paymentMethodManagement,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function set(int $cartId, string $method): bool
    {
        $available = array_map(
            static fn ($paymentMethod): string => (string)$paymentMethod->getCode(),
            $this->paymentMethodManagement->getList($cartId)
        );
        if (!in_array($method, $available, true)) {
            throw new InputException(__('The payment method is not available.'));
        }
        /** @var Quote $cart */
        $cart = $this->cartRepository->getActive($cartId);
        $cart->getPayment()->setMethod($method);
        $cart->setTotalsCollectedFlag(false);
        // the repository save collects the totals
        $this->cartRepository->save($cart);

        return true;
    }
}
