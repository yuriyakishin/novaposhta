<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Address\RateResult\ErrorFactory;
use Magento\Quote\Model\Quote\Address\RateResult\Method;
use Magento\Quote\Model\Quote\Address\RateResult\MethodFactory;
use Magento\Shipping\Model\Rate\Result;
use Magento\Shipping\Model\Rate\ResultFactory;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Yu\NovaPoshta\Api\ParcelResolverInterface;
use Yu\NovaPoshta\Api\RateCalculatorInterface;
use Yu\NovaPoshta\Model\Carrier;
use Yu\NovaPoshta\Model\Carrier\DeliveryMethod;
use Yu\NovaPoshta\Model\Carrier\DestinationResolver;
use Yu\NovaPoshta\Model\Carrier\ServiceTypeResolver;
use Yu\NovaPoshta\Model\Data\Parcel;
use Yu\NovaPoshta\Model\Data\Rate;
use Yu\NovaPoshta\Model\Payment\CashOnDelivery;
use Yu\NovaPoshta\Model\ResourceModel\WarehouseSelect;

class CarrierTest extends TestCase
{
    private const CITY = '00000000-0000-0000-0000-000000000002';
    private const ALL_METHODS = 'novaposhta_to_warehouse,novaposhta_to_postomat,novaposhta_to_door';

    /** @var array<string, mixed> */
    private array $settings = [];
    private DestinationResolver&MockObject $destinationResolver;
    private WarehouseSelect&MockObject $warehouseSelect;
    private RateCalculatorInterface&MockObject $rateCalculator;
    private ScopeConfigInterface&MockObject $scopeConfig;
    private ResultFactory&MockObject $resultFactory;
    private MethodFactory&MockObject $methodFactory;
    private ParcelResolverInterface&MockObject $parcelResolver;
    private ServiceTypeResolver&MockObject $serviceTypeResolver;

    protected function setUp(): void
    {
        $this->settings = [
            'carriers/novaposhta/active' => '1',
            'carriers/novaposhta/title' => 'Nova Poshta',
            'carriers/novaposhta/allowed_methods' => self::ALL_METHODS,
            'carriers/novaposhta/name_ww' => 'To a branch',
            'carriers/novaposhta/name_wp' => 'To a parcel locker',
            'carriers/novaposhta/name_wd' => 'Courier',
            CashOnDelivery::XML_PATH_ACTIVE => '0',
        ];
        $this->scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $this->scopeConfig->method('getValue')
            ->willReturnCallback(fn (string $path) => $this->settings[$path] ?? null);
        $this->scopeConfig->method('isSetFlag')
            ->willReturnCallback(fn (string $path): bool => !empty($this->settings[$path]));

        $this->resultFactory = $this->createMock(ResultFactory::class);
        $this->resultFactory->method('create')->willReturnCallback(
            fn (): Result => new Result($this->createMock(StoreManagerInterface::class))
        );
        $priceCurrency = $this->createMock(PriceCurrencyInterface::class);
        $priceCurrency->method('round')->willReturnArgument(0);
        $this->methodFactory = $this->createMock(MethodFactory::class);
        $this->methodFactory->method('create')->willReturnCallback(static fn (): Method => new Method($priceCurrency));

        $this->destinationResolver = $this->createMock(DestinationResolver::class);
        $this->destinationResolver->method('resolve')->willReturn(self::CITY);
        $this->parcelResolver = $this->createMock(ParcelResolverInterface::class);
        $this->parcelResolver->method('fromRateRequest')
            ->willReturn((new Parcel())->setWeight(1.0)->setDeclaredCost(500.0));
        $this->warehouseSelect = $this->createMock(WarehouseSelect::class);
        $this->warehouseSelect->method('hasSelectable')->willReturn(true);
        $this->rateCalculator = $this->createMock(RateCalculatorInterface::class);
        $this->rateCalculator->method('calculate')->willReturn(new Rate(80.0, 80.0, '2030-01-02', false));

        $this->serviceTypeResolver = $this->createMock(ServiceTypeResolver::class);
        $this->serviceTypeResolver->method('resolve')
            ->willReturnCallback(static fn (DeliveryMethod $m): \Yu\NovaPoshtaApi\Enum\ServiceType => $m->serviceType());
    }

    public function testInactiveCarrierIsHidden(): void
    {
        $this->settings['carriers/novaposhta/active'] = '0';

        $this->assertFalse($this->carrier()->collectRates($this->request()));
    }

    public function testOtherCountryIsHidden(): void
    {
        $this->assertFalse($this->carrier()->collectRates($this->request('PL')));
    }

    public function testEmptyCountryStillGivesRates(): void
    {
        $this->assertCount(3, $this->rates($this->request('')));
    }

    public function testUnknownCityIsHidden(): void
    {
        $resolver = $this->createMock(DestinationResolver::class);
        $resolver->method('resolve')->willReturn(null);
        $this->destinationResolver = $resolver;

        $this->assertFalse($this->carrier()->collectRates($this->request()));
    }

    public function testMethodsWithoutFittingPointAreSkippedButCourierStays(): void
    {
        $select = $this->createMock(WarehouseSelect::class);
        $select->method('hasSelectable')->willReturn(false);
        $this->warehouseSelect = $select;

        $this->assertSame(['novaposhta_to_door'], $this->codes($this->request()));
    }

    public function testMethodsComeInFixedOrder(): void
    {
        $this->settings['carriers/novaposhta/allowed_methods'] = 'novaposhta_to_door,novaposhta_to_warehouse';

        $this->assertSame(['novaposhta_to_warehouse', 'novaposhta_to_door'], $this->codes($this->request()));
    }

    public function testRateCarriesTariffAndDate(): void
    {
        $rate = $this->rates($this->request())[0];

        $this->assertSame('novaposhta', $rate->getCarrier());
        $this->assertSame('To a branch', $rate->getMethodTitle());
        $this->assertSame(80.0, $rate->getPrice());
        $this->assertSame(80.0, $rate->getData('novaposhta_carrier_cost'));
        $this->assertSame('2030-01-02', $rate->getData('novaposhta_delivery_date'));
    }

    public function testCartRuleFreeShippingKeepsTariffAsCost(): void
    {
        $request = $this->request();
        $request->setFreeShipping(true);

        $rate = $this->rates($request)[0];

        $this->assertSame(0.0, $rate->getPrice());
        $this->assertSame(80.0, $rate->getCost());
        $this->assertSame('To a branch', $rate->getMethodTitle());
    }

    public function testFreeMethodIsMarkedWhenCashOnDeliveryIsOn(): void
    {
        $this->settings[CashOnDelivery::XML_PATH_ACTIVE] = '1';
        $request = $this->request();
        $request->setFreeShipping(true);

        $this->assertSame('To a branch (free with online payment)', $this->rates($request)[0]->getMethodTitle());
    }

    public function testPaidMethodIsNotMarked(): void
    {
        $this->settings[CashOnDelivery::XML_PATH_ACTIVE] = '1';

        $this->assertSame('To a branch', $this->rates($this->request())[0]->getMethodTitle());
    }

    public function testMethodWithoutRateIsSkipped(): void
    {
        $calculator = $this->createMock(RateCalculatorInterface::class);
        $calculator->method('calculate')->willReturnCallback(
            static fn (string $serviceType): ?Rate => $serviceType === 'WarehouseDoors'
                ? null
                : new Rate(1.0, 1.0, null, false)
        );
        $this->rateCalculator = $calculator;

        $this->assertSame(['novaposhta_to_warehouse', 'novaposhta_to_postomat'], $this->codes($this->request()));
    }

    private function request(string $country = 'UA'): RateRequest
    {
        return new RateRequest(['dest_country_id' => $country, 'store_id' => 1]);
    }

    /**
     * @return list<Method>
     */
    private function rates(RateRequest $request): array
    {
        $result = $this->carrier()->collectRates($request);
        $this->assertInstanceOf(Result::class, $result);

        return $result->getAllRates();
    }

    /**
     * @return list<string>
     */
    private function codes(RateRequest $request): array
    {
        return array_map(static fn (Method $rate): string => (string)$rate->getMethod(), $this->rates($request));
    }

    private function carrier(): Carrier
    {
        return new Carrier(
            $this->scopeConfig,
            $this->createMock(ErrorFactory::class),
            $this->createMock(LoggerInterface::class),
            $this->resultFactory,
            $this->methodFactory,
            $this->destinationResolver,
            $this->parcelResolver,
            $this->rateCalculator,
            $this->warehouseSelect,
            $this->serviceTypeResolver
        );
    }
}
