<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Delivery;

use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;
use Yu\NovaPoshta\Api\CartDeliveryManagementInterface;
use Yu\NovaPoshta\Api\Data\DeliveryInterface;
use Yu\NovaPoshta\Api\GuestCartDeliveryManagementInterface;

/**
 * Guest wrapper: resolves the masked cart ID and delegates to CartDeliveryManagementInterface.
 */
class GuestCartDeliveryManagement implements GuestCartDeliveryManagementInterface
{
    public function __construct(
        private readonly MaskedQuoteIdToQuoteIdInterface $maskedQuoteIdToQuoteId,
        private readonly CartDeliveryManagementInterface $cartDeliveryManagement,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function get(string $cartId): ?DeliveryInterface
    {
        return $this->cartDeliveryManagement->get($this->maskedQuoteIdToQuoteId->execute($cartId));
    }

    /**
     * @inheritdoc
     */
    public function set(string $cartId, DeliveryInterface $delivery): DeliveryInterface
    {
        return $this->cartDeliveryManagement->set($this->maskedQuoteIdToQuoteId->execute($cartId), $delivery);
    }
}
