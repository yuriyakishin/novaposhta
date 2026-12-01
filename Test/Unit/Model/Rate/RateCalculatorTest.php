<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Model\Rate;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Api\Data\RateInterfaceFactory;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshta\Model\Data\Parcel;
use Yu\NovaPoshta\Model\Data\Rate;
use Yu\NovaPoshta\Model\Rate\DeliveryDateProvider;
use Yu\NovaPoshta\Model\Rate\RateCalculator;
use Yu\NovaPoshta\Model\Rate\TariffProvider;

class RateCalculatorTest extends TestCase
{
    private const CITY = '00000000-0000-0000-0000-00000000c1ty';

    private Config&MockObject $config;
    private TariffProvider&MockObject $tariffProvider;
    private DeliveryDateProvider&MockObject $deliveryDateProvider;
    private RateCalculator $calculator;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->tariffProvider = $this->createMock(TariffProvider::class);
        $this->deliveryDateProvider = $this->createMock(DeliveryDateProvider::class);
        $rateFactory = $this->createMock(RateInterfaceFactory::class);
        $rateFactory->method('create')->willReturnCallback(static fn (array $data): Rate => new Rate(...$data));
        $this->calculator = new RateCalculator(
            $this->config,
            $this->tariffProvider,
            $this->deliveryDateProvider,
            $rateFactory
        );
    }

    public function testUnknownServiceTypeGivesNoRateAndAsksNothing(): void
    {
        $this->tariffProvider->expects($this->never())->method('getCost');

        $this->assertNull($this->calculator->calculate('Foo', self::CITY, $this->parcel(500)));
    }

    public function testThresholdMakesDeliveryFreeButKeepsTariff(): void
    {
        $this->givenSettings(free: 1000.0, fixed: 50.0);
        $this->tariffProvider->method('getCost')->willReturn(80.0);

        $rate = $this->calculator->calculate('WarehouseWarehouse', self::CITY, $this->parcel(1000));

        $this->assertSame(0.0, $rate->getPrice());
        $this->assertSame(80.0, $rate->getCarrierCost());
        $this->assertFalse($rate->isFallback());
    }

    public function testFixedPriceBelowThreshold(): void
    {
        $this->givenSettings(free: 1000.0, fixed: 50.0);
        $this->tariffProvider->method('getCost')->willReturn(80.0);

        $rate = $this->calculator->calculate('WarehouseWarehouse', self::CITY, $this->parcel(999.99));

        $this->assertSame(50.0, $rate->getPrice());
        $this->assertSame(80.0, $rate->getCarrierCost());
    }

    public function testTariffWithoutStoreRules(): void
    {
        $this->givenSettings();
        $this->tariffProvider->method('getCost')->willReturn(80.0);

        $rate = $this->calculator->calculate('WarehouseWarehouse', self::CITY, $this->parcel(500));

        $this->assertSame(80.0, $rate->getPrice());
        $this->assertFalse($rate->isFallback());
    }

    public function testFallbackPriceWhenTariffIsUnknown(): void
    {
        $this->givenSettings(fallback: 120.0);
        $this->tariffProvider->method('getCost')->willReturn(null);

        $rate = $this->calculator->calculate('WarehouseWarehouse', self::CITY, $this->parcel(500));

        $this->assertSame(120.0, $rate->getPrice());
        $this->assertNull($rate->getCarrierCost());
        $this->assertTrue($rate->isFallback());
    }

    public function testNoRateWithoutTariffAndFallback(): void
    {
        $this->givenSettings();
        $this->tariffProvider->method('getCost')->willReturn(null);

        $this->assertNull($this->calculator->calculate('WarehouseWarehouse', self::CITY, $this->parcel(500)));
    }

    public function testDeliveryDateOnlyWhenShown(): void
    {
        $this->givenSettings();
        $this->tariffProvider->method('getCost')->willReturn(80.0);
        $this->deliveryDateProvider->expects($this->never())->method('getDate');

        $rate = $this->calculator->calculate('WarehouseWarehouse', self::CITY, $this->parcel(500));

        $this->assertNull($rate->getDeliveryDate());
    }

    public function testDeliveryDateFromNovaPoshta(): void
    {
        $this->givenSettings(showDate: true);
        $this->tariffProvider->method('getCost')->willReturn(80.0);
        $this->deliveryDateProvider->method('getDate')->with('WarehouseDoors', self::CITY)->willReturn('2030-01-02');

        $rate = $this->calculator->calculate('WarehouseDoors', self::CITY, $this->parcel(500));

        $this->assertSame('2030-01-02', $rate->getDeliveryDate());
    }

    public function testSettingsOfTheMethodOfTheServiceType(): void
    {
        $this->config->method('getFixedPrice')->willReturnCallback(
            static fn (DeliveryMethod $method): ?float => $method === DeliveryMethod::Postomat ? 45.0 : 70.0
        );
        $this->tariffProvider->method('getCost')->willReturn(80.0);

        $rate = $this->calculator->calculate('DoorsPostomat', self::CITY, $this->parcel(500));

        $this->assertSame(45.0, $rate->getPrice());
    }

    private function givenSettings(
        ?float $free = null,
        ?float $fixed = null,
        ?float $fallback = null,
        bool $showDate = false
    ): void {
        $this->config->method('getFreeShippingThreshold')->willReturn($free);
        $this->config->method('getFixedPrice')->willReturn($fixed);
        $this->config->method('getFallbackPrice')->willReturn($fallback);
        $this->config->method('isDeliveryDateShown')->willReturn($showDate);
    }

    private function parcel(float $declaredCost): Parcel
    {
        return (new Parcel())->setWeight(1.0)->setDeclaredCost($declaredCost);
    }
}
