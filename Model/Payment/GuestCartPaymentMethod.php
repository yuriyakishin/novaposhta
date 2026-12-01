<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Payment;

use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;
use Yu\NovaPoshta\Api\CartPaymentMethodInterface;
use Yu\NovaPoshta\Api\GuestCartPaymentMethodInterface;

/**
 * Guest wrapper: resolves the masked cart ID and delegates to CartPaymentMethodInterface.
 */
class GuestCartPaymentMethod implements GuestCartPaymentMethodInterface
{
    public function __construct(
        private readonly MaskedQuoteIdToQuoteIdInterface $maskedQuoteIdToQuoteId,
        private readonly CartPaymentMethodInterface $cartPaymentMethod,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function set(string $cartId, string $method): bool
    {
        return $this->cartPaymentMethod->set($this->maskedQuoteIdToQuoteId->execute($cartId), $method);
    }
}
