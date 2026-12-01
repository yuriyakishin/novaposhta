<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Search;

use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;
use Yu\NovaPoshta\Api\CartWarehouseSearchInterface;
use Yu\NovaPoshta\Api\GuestCartWarehouseSearchInterface;

/**
 * Guest wrapper: resolves the masked cart ID and delegates to CartWarehouseSearchInterface.
 */
class GuestCartWarehouseSearch implements GuestCartWarehouseSearchInterface
{
    public function __construct(
        private readonly MaskedQuoteIdToQuoteIdInterface $maskedQuoteIdToQuoteId,
        private readonly CartWarehouseSearchInterface $cartWarehouseSearch,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function search(
        string $cartId,
        string $cityRef,
        string $serviceType,
        ?string $query = null,
        int $limit = 50
    ): array {
        return $this->cartWarehouseSearch->search(
            $this->maskedQuoteIdToQuoteId->execute($cartId),
            $cityRef,
            $serviceType,
            $query,
            $limit
        );
    }
}
