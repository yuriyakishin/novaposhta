<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Model\Directory;

use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Model\Directory\RowMapper;
use Yu\NovaPoshtaApi\Model\City;
use Yu\NovaPoshtaApi\Model\Warehouse;

class RowMapperTest extends TestCase
{
    private const UPDATED_AT = '2030-01-01 00:00:00';

    private RowMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new RowMapper();
    }

    public function testCityKeepsBothLanguages(): void
    {
        $row = $this->mapper->mapCity(new City([
            'Ref' => '00000000-0000-0000-0000-000000000002',
            'Description' => 'Київ',
            'DescriptionRu' => 'Киев',
            'SettlementTypeDescription' => 'місто',
            'SettlementTypeDescriptionRu' => 'город',
            'Area' => '00000000-0000-0000-0000-0000000000a0',
            'AreaDescription' => 'Київська',
            'AreaDescriptionRu' => 'Киевская',
            'CityID' => '4',
        ]), self::UPDATED_AT);

        $this->assertSame([
            'ref' => '00000000-0000-0000-0000-000000000002',
            'name_ua' => 'Київ',
            'name_ru' => 'Киев',
            'type_ua' => 'місто',
            'type_ru' => 'город',
            'area_ref' => '00000000-0000-0000-0000-0000000000a0',
            'area_ua' => 'Київська',
            'area_ru' => 'Киевская',
            'np_city_id' => 4,
            'updated_at' => self::UPDATED_AT,
        ], $row);
    }

    public function testCityWithoutRefOrNameIsSkipped(): void
    {
        $this->assertNull($this->mapper->mapCity(new City(['Description' => 'Київ']), self::UPDATED_AT));
        $this->assertNull($this->mapper->mapCity(new City(['Ref' => 'x']), self::UPDATED_AT));
    }

    public function testLongNamesAreCutToTheColumn(): void
    {
        $city = new City(['Ref' => 'x', 'Description' => str_repeat('ї', 150)]);

        $row = $this->mapper->mapCity($city, self::UPDATED_AT);

        $this->assertSame(100, mb_strlen($row['name_ua']));
        $this->assertNull($row['name_ru']);
    }

    public function testWarehouseColumns(): void
    {
        $row = $this->mapper->mapWarehouse(new Warehouse([
            'Ref' => '00000000-0000-0000-0000-000000000003',
            'CityRef' => '00000000-0000-0000-0000-000000000002',
            'Number' => '12',
            'CategoryOfWarehouse' => 'Postomat',
            'TypeOfWarehouse' => '00000000-0000-0000-0000-0000000000b0',
            'PostMachineType' => 'FullDayService',
            'WarehouseStatus' => 'Working',
            'DenyToSelect' => '0',
            'Description' => 'Поштомат №12',
            'DescriptionRu' => 'Почтомат №12',
            'ShortAddress' => 'вул. Нова, 1',
            'PostalCodeUA' => '1001',
            'TotalMaxWeightAllowed' => '20',
            'PlaceMaxWeightAllowed' => '',
            'ReceivingLimitationsOnDimensions' => ['Width' => 40, 'Height' => 30, 'Length' => 60],
            'MaxDeclaredCost' => null,
            'PaymentAccess' => '1',
            'CanGetMoneyTransfer' => true,
            'Schedule' => ['Monday' => '08:00-20:00'],
            'Latitude' => 50.45,
            'Longitude' => 30.52,
        ]), self::UPDATED_AT);

        $this->assertSame(12, $row['number']);
        $this->assertSame('Postomat', $row['category']);
        $this->assertSame(0, $row['deny_to_select']);
        $this->assertSame('01001', $row['postcode']);
        $this->assertSame(20.0, $row['max_weight_total']);
        $this->assertNull($row['max_weight_place']);
        $this->assertSame(40, $row['max_width']);
        $this->assertSame(30, $row['max_height']);
        $this->assertSame(60, $row['max_length']);
        $this->assertNull($row['max_declared_cost']);
        $this->assertSame(1, $row['payment_access']);
        $this->assertSame(1, $row['can_get_money_transfer']);
        $this->assertSame('{"Monday":"08:00-20:00"}', $row['schedule']);
        $this->assertNull($row['address_ru']);
        $this->assertSame(self::UPDATED_AT, $row['updated_at']);
    }

    public function testWarehouseWithoutLimitsOrSchedule(): void
    {
        $row = $this->mapper->mapWarehouse(new Warehouse([
            'Ref' => 'x',
            'CityRef' => 'y',
            'Description' => 'Відділення №1',
            'Schedule' => ['Понеділок' => '09:00-18:00'],
        ]), self::UPDATED_AT);

        $this->assertNull($row['max_width']);
        $this->assertNull($row['number']);
        $this->assertNull($row['postcode']);
        $this->assertSame('{"Понеділок":"09:00-18:00"}', $row['schedule']);
    }

    public function testWarehouseWithoutCityIsSkipped(): void
    {
        $this->assertNull($this->mapper->mapWarehouse(new Warehouse(['Ref' => 'x']), self::UPDATED_AT));
    }
}
