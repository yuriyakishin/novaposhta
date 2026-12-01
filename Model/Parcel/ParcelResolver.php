<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Parcel;

use Magento\Framework\DataObject;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;
use Yu\NovaPoshta\Api\Data\ParcelInterface;
use Yu\NovaPoshta\Api\Data\ParcelInterfaceFactory;
use Yu\NovaPoshta\Api\ParcelResolverInterface;
use Yu\NovaPoshta\Model\Config;

/**
 * Builds a parcel from product dimensions and weights; converts lbs to kg, weight is never zero.
 */
class ParcelResolver implements ParcelResolverInterface
{
    private const KG_PER_LB = 0.45359237;
    private const UNIT_LBS = 'lbs';

    public function __construct(
        private readonly ParcelInterfaceFactory $parcelFactory,
        private readonly Config $config,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function fromCart(CartInterface $cart): ParcelInterface
    {
        $items = $cart instanceof Quote ? $cart->getAllVisibleItems() : (array)$cart->getItems();
        $weight = 0.0;
        $declaredCost = 0.0;
        $products = [];
        foreach ($items as $item) {
            if ($item->getProduct() === null || $item->getProduct()->isVirtual()) {
                continue;
            }
            $weight += (float)$item->getWeight() * (float)$item->getQty();
            $declaredCost += (float)$item->getBaseRowTotal() - (float)$item->getBaseDiscountAmount();
            $children = $item->getChildren();
            foreach ($children === [] ? [$item] : $children as $physical) {
                $products[] = $physical->getProduct();
            }
        }

        return $this->build($weight, $declaredCost, $products, (int)$cart->getStoreId());
    }

    /**
     * @inheritdoc
     */
    public function fromRateRequest(RateRequest $request): ParcelInterface
    {
        $products = [];
        foreach ((array)$request->getAllItems() as $item) {
            // parents of configurable/bundle items come with their children; the children carry the size
            if ($item->getHasChildren() || $item->getProduct() === null || $item->getProduct()->isVirtual()) {
                continue;
            }
            $products[] = $item->getProduct();
        }
        $storeId = $request->getStoreId() === null ? null : (int)$request->getStoreId();

        return $this->build(
            (float)$request->getPackageWeight(),
            (float)$request->getPackageValueWithDiscount(),
            $products,
            $storeId
        );
    }

    /**
     * @inheritdoc
     */
    public function fromOrder(OrderInterface $order): ParcelInterface
    {
        $items = $order instanceof Order ? $order->getAllVisibleItems() : (array)$order->getItems();
        $weight = 0.0;
        $declaredCost = 0.0;
        $products = [];
        foreach ($items as $item) {
            if ($item->getParentItemId() || $item->getIsVirtual()) {
                continue;
            }
            $weight += (float)$item->getWeight() * (float)$item->getQtyOrdered();
            $declaredCost += (float)$item->getBaseRowTotal() - (float)$item->getBaseDiscountAmount();
            $children = $item->getChildrenItems();
            foreach ($children === [] ? [$item] : $children as $physical) {
                if ($physical->getProduct() !== null) {
                    $products[] = $physical->getProduct();
                }
            }
        }

        return $this->build($weight, $declaredCost, $products, (int)$order->getStoreId());
    }

    /**
     * Parcel in kg (default weight when empty); each size is the largest among the products.
     *
     * @param float $weight
     * @param float $declaredCost
     * @param list<DataObject> $products
     * @param int|null $storeId
     * @return ParcelInterface
     */
    private function build(float $weight, float $declaredCost, array $products, ?int $storeId): ParcelInterface
    {
        if ($this->config->getWeightUnit($storeId) === self::UNIT_LBS) {
            $weight *= self::KG_PER_LB;
        }
        if ($weight <= 0) {
            $weight = $this->config->getDefaultWeight($storeId);
        }

        $parcel = $this->parcelFactory->create();
        $parcel->setWeight(round($weight, 3));
        $parcel->setDeclaredCost(round(max($declaredCost, 0.0), 2));

        foreach ($this->config->getDimensionAttributes() as $dimension => $attribute) {
            $max = null;
            foreach ($products as $product) {
                $value = $product->getData($attribute);
                if (is_numeric($value) && (float)$value > 0) {
                    $max = max($max ?? 0, (int)ceil((float)$value));
                }
            }
            match ($dimension) {
                'width' => $parcel->setWidth($max),
                'height' => $parcel->setHeight($max),
                'length' => $parcel->setLength($max),
            };
        }

        return $parcel;
    }
}
