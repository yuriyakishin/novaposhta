<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Model\Delivery;

use Magento\Framework\Exception\InputException;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Api\Data\DeliveryInterfaceFactory;
use Yu\NovaPoshta\Api\Data\WarehouseInterface;
use Yu\NovaPoshta\Api\ParcelResolverInterface;
use Yu\NovaPoshta\Api\WarehouseRepositoryInterface;
use Yu\NovaPoshta\Model\Data\Delivery;
use Yu\NovaPoshta\Model\Data\Parcel;
use Yu\NovaPoshta\Model\Delivery\DeliveryValidator;
use Yu\NovaPoshta\Model\ResourceModel\CityLookup;
use Yu\NovaPoshta\Model\ResourceModel\WarehouseSelect;
use Yu\NovaPoshtaApi\Enum\WarehouseCategory;

class DeliveryValidatorTest extends TestCase
{
    private const CITY = '00000000-0000-0000-0000-000000000002';
    private const POINT = '00000000-0000-0000-0000-000000000003';
    private const STREET = '00000000-0000-0000-0000-000000000004';

    private CityLookup&MockObject $cityLookup;
    private WarehouseSelect&MockObject $warehouseSelect;
    private WarehouseRepositoryInterface&MockObject $warehouseRepository;
    private Parcel $parcel;
    private DeliveryValidator $validator;

    protected function setUp(): void
    {
        $this->cityLookup = $this->createMock(CityLookup::class);
        $this->cityLookup->method('isSelectable')
            ->willReturnCallback(static fn (string $ref): bool => $ref === self::CITY);
        $this->warehouseSelect = $this->createMock(WarehouseSelect::class);
        $this->warehouseRepository = $this->createMock(WarehouseRepositoryInterface::class);
        $this->parcel = (new Parcel())->setWeight(1.0)->setDeclaredCost(500.0);
        $parcelResolver = $this->createMock(ParcelResolverInterface::class);
        $parcelResolver->method('fromCart')->willReturn($this->parcel);
        $factory = $this->createMock(DeliveryInterfaceFactory::class);
        $factory->method('create')->willReturnCallback(static fn (): Delivery => new Delivery());

        $this->validator = new DeliveryValidator(
            $this->cityLookup,
            $this->warehouseSelect,
            $this->warehouseRepository,
            $parcelResolver,
            $factory
        );
    }

    public function testUnknownServiceTypeIsRejected(): void
    {
        $this->expectException(InputException::class);
        $this->expectExceptionMessage('Choose a Nova Poshta delivery method.');

        $this->validate($this->delivery(['service_type' => 'Foo']));
    }

    public function testCityOutsideTheDirectoryIsRejected(): void
    {
        $this->expectExceptionMessage('Nova Poshta does not deliver to this city. Choose the city from the list.');

        $this->validate($this->delivery([
            'service_type' => 'WarehouseDoors',
            'city_ref' => '00000000-0000-0000-0000-000000000009',
            'street_name' => 'Street',
            'house' => '1',
        ]));
    }

    public function testCityIsFoundByTheAddressNameWithoutRef(): void
    {
        $this->cityLookup->expects($this->once())->method('findRefByName')->with('Київ')->willReturn(self::CITY);

        $result = $this->validate(
            $this->delivery(['service_type' => 'WarehouseDoors', 'street_name' => 'Street', 'house' => '1']),
            'Київ'
        );

        $this->assertSame(self::CITY, $result->getCityRef());
    }

    public function testSenderSideOfTheServiceTypeIsNormalized(): void
    {
        $this->givenPoint(true);

        $result = $this->validate($this->delivery([
            'service_type' => 'DoorsPostomat',
            'city_ref' => self::CITY,
            'warehouse_ref' => self::POINT,
        ]));

        $this->assertSame('WarehousePostomat', $result->getServiceType());
    }

    public function testCourierNeedsAHouse(): void
    {
        $this->expectExceptionMessage('Enter the street and house number for courier delivery.');

        $this->validate($this->delivery([
            'service_type' => 'WarehouseDoors',
            'city_ref' => self::CITY,
            'street_name' => 'Street',
            'house' => '  ',
        ]));
    }

    public function testCourierAddressIsCleaned(): void
    {
        $result = $this->validate($this->delivery([
            'service_type' => 'WarehouseDoors',
            'city_ref' => self::CITY,
            'street_ref' => 'not-a-ref',
            'street_name' => '  ' . str_repeat('a', 300),
            'house' => str_repeat('1', 30),
            'warehouse_ref' => self::POINT,
        ]));

        $this->assertNull($result->getStreetRef());
        $this->assertSame(255, mb_strlen((string)$result->getStreetName()));
        $this->assertSame(20, mb_strlen((string)$result->getHouse()));
        $this->assertNull($result->getFlat());
        $this->assertNull($result->getWarehouseRef());
    }

    public function testCourierKeepsAValidStreetRef(): void
    {
        $result = $this->validate($this->delivery([
            'service_type' => 'WarehouseDoors',
            'city_ref' => self::CITY,
            'street_ref' => self::STREET,
            'street_name' => 'Street',
            'house' => '5',
            'flat' => '12',
        ]));

        $this->assertSame(self::STREET, $result->getStreetRef());
        $this->assertSame('12', $result->getFlat());
    }

    public function testPointThatDoesNotFitIsRejected(): void
    {
        $this->warehouseSelect->expects($this->once())
            ->method('isSelectable')
            ->with(self::POINT, self::CITY, [WarehouseCategory::Postomat], $this->parcel)
            ->willReturn(false);
        $this->expectExceptionMessage('Choose a Nova Poshta point from the list for this city.');

        $this->validate($this->delivery([
            'service_type' => 'WarehousePostomat',
            'city_ref' => self::CITY,
            'warehouse_ref' => self::POINT,
        ]));
    }

    public function testPointWithoutRefIsRejected(): void
    {
        $this->expectExceptionMessage('Choose a Nova Poshta point from the list for this city.');

        $this->validate($this->delivery(['service_type' => 'WarehouseWarehouse', 'city_ref' => self::CITY]));
    }

    public function testPointNameComesFromTheDirectoryInTheCartStore(): void
    {
        $this->givenPoint(true);

        $result = $this->validate($this->delivery([
            'service_type' => 'WarehouseWarehouse',
            'city_ref' => self::CITY,
            'warehouse_ref' => self::POINT,
            'warehouse_name' => 'sent by the browser',
            'street_name' => 'ignored',
        ]));

        $this->assertSame(self::POINT, $result->getWarehouseRef());
        $this->assertSame('Відділення №1', $result->getWarehouseName());
        $this->assertNull($result->getStreetName());
    }

    private function givenPoint(bool $selectable): void
    {
        $this->warehouseSelect->method('isSelectable')->willReturn($selectable);
        $warehouse = $this->createMock(WarehouseInterface::class);
        $warehouse->method('getName')->willReturn('Відділення №1');
        $this->warehouseRepository->method('getByRef')->with(self::POINT, 3)->willReturn($warehouse);
    }

    private function validate(Delivery $delivery, string $addressCity = ''): Delivery
    {
        $cart = $this->createMock(Quote::class);
        $cart->method('getStoreId')->willReturn(3);

        return $this->validator->validate($delivery, $cart, $addressCity);
    }

    private function delivery(array $data): Delivery
    {
        return new Delivery($data);
    }
}
