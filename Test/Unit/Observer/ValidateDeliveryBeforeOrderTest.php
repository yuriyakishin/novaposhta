<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Api\Data\ParcelInterface;
use Yu\NovaPoshta\Api\ParcelResolverInterface;
use Yu\NovaPoshta\Model\ResourceModel\CityLookup;
use Yu\NovaPoshta\Model\ResourceModel\WarehouseSelect;
use Yu\NovaPoshta\Observer\ValidateDeliveryBeforeOrder;

class ValidateDeliveryBeforeOrderTest extends TestCase
{
    private WarehouseSelect&MockObject $warehouseSelect;
    private CityLookup&MockObject $cityLookup;
    private ValidateDeliveryBeforeOrder $observer;

    protected function setUp(): void
    {
        $this->warehouseSelect = $this->createMock(WarehouseSelect::class);
        $this->cityLookup = $this->createMock(CityLookup::class);
        $parcelResolver = $this->createMock(ParcelResolverInterface::class);
        $parcelResolver->method('fromCart')->willReturn($this->createMock(ParcelInterface::class));
        $this->observer = new ValidateDeliveryBeforeOrder(
            $this->warehouseSelect,
            $parcelResolver,
            $this->cityLookup
        );
    }

    /**
     * @dataProvider methodProvider
     */
    public function testChoiceOfAnotherCityStopsTheOrder(string $method, string $serviceType): void
    {
        $this->cityLookup->method('hasName')->with('city-ref', 'Львів')->willReturn(false);
        $this->warehouseSelect->method('isSelectable')->willReturn(true);
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('The city in the address has changed. Choose the Nova Poshta delivery again.');

        $this->observer->execute($this->event($method, $serviceType));
    }

    /**
     * @dataProvider methodProvider
     */
    public function testChoiceOfTheAddressCityPasses(string $method, string $serviceType): void
    {
        $this->cityLookup->expects($this->once())->method('hasName')->willReturn(true);
        $this->warehouseSelect->method('isSelectable')->willReturn(true);

        $this->observer->execute($this->event($method, $serviceType));
    }

    public static function methodProvider(): array
    {
        return [
            'branch' => ['novaposhta_novaposhta_to_warehouse', 'WarehouseWarehouse'],
            'courier' => ['novaposhta_novaposhta_to_door', 'WarehouseDoors'],
        ];
    }

    public function testOtherCarrierIsNotChecked(): void
    {
        $this->cityLookup->expects($this->never())->method('hasName');

        $this->observer->execute($this->event('flatrate_flatrate', 'WarehouseWarehouse'));
    }

    private function event(string $shippingMethod, string $serviceType): Observer
    {
        $address = $this->getMockBuilder(Address::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
        $address->setData('shipping_method', $shippingMethod);
        $address->setData('city', 'Львів');
        $address->setData('novaposhta_service_type', $serviceType);
        $address->setData('novaposhta_city_ref', 'city-ref');
        $address->setData('novaposhta_warehouse_ref', 'point');
        $quote = $this->createMock(Quote::class);
        $quote->method('getShippingAddress')->willReturn($address);

        return new Observer(['quote' => $quote]);
    }
}
