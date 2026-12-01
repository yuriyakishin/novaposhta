<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Model\Parcel;

use Magento\Catalog\Model\Product;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Item as QuoteItem;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item as OrderItem;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Api\Data\ParcelInterfaceFactory;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\Data\Parcel;
use Yu\NovaPoshta\Model\Parcel\ParcelResolver;

class ParcelResolverTest extends TestCase
{
    private Config&MockObject $config;
    private ParcelResolver $resolver;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->config->method('getDefaultWeight')->willReturn(0.5);
        $this->config->method('getDimensionAttributes')
            ->willReturn(['width' => 'ts_width', 'height' => 'ts_height', 'length' => 'ts_length']);
        $factory = $this->createMock(ParcelInterfaceFactory::class);
        $factory->method('create')->willReturnCallback(static fn (): Parcel => new Parcel());
        $this->resolver = new ParcelResolver($factory, $this->config);
    }

    public function testCartWeightAndCostSkipVirtualItems(): void
    {
        $cart = $this->cart([
            $this->quoteItem($this->product(), weight: 1.5, qty: 2, rowTotal: 300.0, discount: 50.0),
            $this->quoteItem($this->product(), weight: 0.25, qty: 1, rowTotal: 100.0),
            $this->quoteItem($this->product(virtual: true), weight: 10.0, qty: 1, rowTotal: 999.0),
        ]);

        $parcel = $this->resolver->fromCart($cart);

        $this->assertSame(3.25, $parcel->getWeight());
        $this->assertSame(350.0, $parcel->getDeclaredCost());
    }

    public function testPoundsAreConvertedToKilograms(): void
    {
        $this->config->method('getWeightUnit')->willReturn('lbs');

        $parcel = $this->resolver->fromCart($this->cart([$this->quoteItem($this->product(), weight: 10.0)]));

        $this->assertSame(4.536, $parcel->getWeight());
    }

    public function testMissingWeightFallsBackToTheDefault(): void
    {
        $parcel = $this->resolver->fromCart($this->cart([$this->quoteItem($this->product(), weight: 0.0)]));

        $this->assertSame(0.5, $parcel->getWeight());
    }

    public function testDiscountNeverMakesTheCostNegative(): void
    {
        $item = $this->quoteItem($this->product(), weight: 1.0, rowTotal: 100.0, discount: 150.0);

        $this->assertSame(0.0, $this->resolver->fromCart($this->cart([$item]))->getDeclaredCost());
    }

    public function testDimensionsAreTheBiggestRoundedUp(): void
    {
        $cart = $this->cart([
            $this->quoteItem($this->product(['ts_width' => '10.2', 'ts_height' => 'n/a', 'ts_length' => 30])),
            $this->quoteItem($this->product(['ts_width' => 8, 'ts_height' => 0])),
        ]);

        $parcel = $this->resolver->fromCart($cart);

        $this->assertSame(11, $parcel->getWidth());
        $this->assertNull($parcel->getHeight());
        $this->assertSame(30, $parcel->getLength());
    }

    public function testDimensionWithoutAttributeStaysEmpty(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('getDimensionAttributes')->willReturn(['width' => 'ts_width']);
        $factory = $this->createMock(ParcelInterfaceFactory::class);
        $factory->method('create')->willReturnCallback(static fn (): Parcel => new Parcel());
        $resolver = new ParcelResolver($factory, $config);

        $item = $this->quoteItem($this->product(['ts_width' => 5, 'ts_length' => 9]));

        $parcel = $resolver->fromCart($this->cart([$item]));

        $this->assertSame(5, $parcel->getWidth());
        $this->assertNull($parcel->getLength());
    }

    public function testConfigurableItemTakesSizeFromTheChild(): void
    {
        $child = $this->quoteItem($this->product(['ts_width' => 20]));
        $parent = $this->quoteItem($this->product(['ts_width' => 99]), weight: 1.0, children: [$child]);

        $this->assertSame(20, $this->resolver->fromCart($this->cart([$parent]))->getWidth());
    }

    public function testRateRequestSkipsParentsAndUsesPackageTotals(): void
    {
        $request = new RateRequest([
            'package_weight' => 2.0,
            'package_value_with_discount' => 450.0,
            'store_id' => 1,
            'all_items' => [
                $this->rateItem($this->product(['ts_width' => 99]), hasChildren: true),
                $this->rateItem($this->product(['ts_width' => 15])),
                $this->rateItem($this->product(['ts_width' => 70], virtual: true)),
            ],
        ]);

        $parcel = $this->resolver->fromRateRequest($request);

        $this->assertSame(2.0, $parcel->getWeight());
        $this->assertSame(450.0, $parcel->getDeclaredCost());
        $this->assertSame(15, $parcel->getWidth());
    }

    public function testOrderSkipsChildItemsAndUsesOrderedQty(): void
    {
        $order = $this->createMock(Order::class);
        $order->method('getStoreId')->willReturn(1);
        $order->method('getAllVisibleItems')->willReturn([
            $this->orderItem(['weight' => 2.0, 'qty_ordered' => 3, 'base_row_total' => 600.0]),
            $this->orderItem(['weight' => 5.0, 'qty_ordered' => 1, 'base_row_total' => 100.0, 'parent_item_id' => 7]),
            $this->orderItem(['weight' => 5.0, 'qty_ordered' => 1, 'base_row_total' => 100.0, 'is_virtual' => 1]),
        ]);

        $parcel = $this->resolver->fromOrder($order);

        $this->assertSame(6.0, $parcel->getWeight());
        $this->assertSame(600.0, $parcel->getDeclaredCost());
    }

    private function cart(array $items): Quote&MockObject
    {
        $cart = $this->createMock(Quote::class);
        $cart->method('getAllVisibleItems')->willReturn($items);
        $cart->method('getStoreId')->willReturn(1);

        return $cart;
    }

    private function quoteItem(
        Product $product,
        float $weight = 1.0,
        float $qty = 1,
        float $rowTotal = 100.0,
        float $discount = 0.0,
        array $children = []
    ): QuoteItem&MockObject {
        $item = $this->getMockBuilder(QuoteItem::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getProduct', 'getChildren'])
            ->getMock();
        $item->method('getProduct')->willReturn($product);
        $item->method('getChildren')->willReturn($children);
        $item->setData([
            'weight' => $weight,
            'qty' => $qty,
            'base_row_total' => $rowTotal,
            'base_discount_amount' => $discount,
        ]);

        return $item;
    }

    private function rateItem(Product $product, bool $hasChildren = false): QuoteItem&MockObject
    {
        $item = $this->getMockBuilder(QuoteItem::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getProduct'])
            ->getMock();
        $item->method('getProduct')->willReturn($product);
        $item->setData('has_children', $hasChildren);

        return $item;
    }

    private function orderItem(array $data): OrderItem&MockObject
    {
        $item = $this->getMockBuilder(OrderItem::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getProduct', 'getChildrenItems'])
            ->getMock();
        $item->method('getProduct')->willReturn($this->product());
        $item->method('getChildrenItems')->willReturn([]);
        $item->setData($data);

        return $item;
    }

    private function product(array $data = [], bool $virtual = false): Product&MockObject
    {
        $product = $this->getMockBuilder(Product::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['isVirtual'])
            ->getMock();
        $product->method('isVirtual')->willReturn($virtual);
        $product->setData($data);

        return $product;
    }
}
