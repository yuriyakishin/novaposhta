<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Plugin\Quote;

use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Model\Delivery\AddressFields;
use Yu\NovaPoshta\Model\Delivery\AddressWriter;
use Yu\NovaPoshta\Model\ResourceModel\CityLookup;
use Yu\NovaPoshta\Plugin\Quote\KeepDeliveryOnCustomerAddressImport;

/**
 * Saving the cart copied a saved customer address over the point the customer had picked.
 */
class KeepDeliveryOnCustomerAddressImportTest extends TestCase
{
    private const CITY = '00000000-0000-0000-0000-000000000002';

    private AddressWriter&MockObject $addressWriter;
    private CityLookup&MockObject $cityLookup;
    private KeepDeliveryOnCustomerAddressImport $plugin;

    protected function setUp(): void
    {
        $this->addressWriter = $this->createMock(AddressWriter::class);
        $this->cityLookup = $this->createMock(CityLookup::class);
        $this->plugin = new KeepDeliveryOnCustomerAddressImport($this->addressWriter, $this->cityLookup);
    }

    public function testChoiceWinsOverSavedAddressOfTheSameCity(): void
    {
        $address = $this->address(['city' => 'Київ']);
        $this->cityLookup->method('hasName')->with(self::CITY, 'Київ')->willReturn(true);
        $this->addressWriter->expects($this->once())->method('fillStandardFields')->with($address, 4);

        $this->assertSame($address, $this->plugin->afterImportCustomerAddressData($address, $address));
    }

    public function testChoiceAppliedInThisRequestWinsWhateverTheCity(): void
    {
        $address = $this->address(['city' => 'Львів', AddressWriter::APPLIED_FLAG => true]);
        $this->cityLookup->method('hasName')->willReturn(false);
        $this->addressWriter->expects($this->once())->method('fillStandardFields');

        $this->plugin->afterImportCustomerAddressData($address, $address);
    }

    public function testSavedAddressOfAnotherCityWins(): void
    {
        $address = $this->address(['city' => 'Львів']);
        $this->cityLookup->method('hasName')->willReturn(false);
        $this->addressWriter->expects($this->never())->method('fillStandardFields');

        $this->plugin->afterImportCustomerAddressData($address, $address);
    }

    public function testAddressWithoutChoiceIsLeftAlone(): void
    {
        $address = $this->address([AddressFields::SERVICE_TYPE => null]);
        $this->addressWriter->expects($this->never())->method('fillStandardFields');

        $this->plugin->afterImportCustomerAddressData($address, $address);
    }

    public function testBillingAddressIsLeftAlone(): void
    {
        $address = $this->address(['address_type' => Address::TYPE_BILLING]);
        $this->addressWriter->expects($this->never())->method('fillStandardFields');

        $this->plugin->afterImportCustomerAddressData($address, $address);
    }

    private function address(array $data): Address&MockObject
    {
        $quote = $this->createMock(Quote::class);
        $quote->method('getStoreId')->willReturn(4);
        $address = $this->getMockBuilder(Address::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getQuote'])
            ->getMock();
        $address->method('getQuote')->willReturn($quote);
        $address->setData($data + [
            'address_type' => Address::TYPE_SHIPPING,
            AddressFields::SERVICE_TYPE => 'WarehouseWarehouse',
            AddressFields::CITY_REF => self::CITY,
        ]);

        return $address;
    }
}
