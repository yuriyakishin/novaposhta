<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Search;

use Magento\Quote\Api\CartRepositoryInterface;
use Yu\NovaPoshta\Api\CartWarehouseSearchInterface;
use Yu\NovaPoshta\Api\ParcelResolverInterface;
use Yu\NovaPoshta\Api\WarehouseSearchInterface;

/**
 * Point search scoped to a customer cart: parcel dimensions are resolved from the cart items.
 */
class CartWarehouseSearch implements CartWarehouseSearchInterface
{
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly ParcelResolverInterface $parcelResolver,
        private readonly WarehouseSearchInterface $warehouseSearch,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function search(
        int $cartId,
        string $cityRef,
        string $serviceType,
        ?string $query = null,
        int $limit = 50
    ): array {
        $cart = $this->cartRepository->getActive($cartId);

        return $this->warehouseSearch->search(
            $cityRef,
            $serviceType,
            $query,
            $this->parcelResolver->fromCart($cart),
            $limit,
            (int)$cart->getStoreId()
        );
    }
}
