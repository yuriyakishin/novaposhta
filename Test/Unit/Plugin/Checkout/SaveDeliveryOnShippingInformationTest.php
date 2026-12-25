<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Plugin\Checkout;

use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Checkout\Api\ShippingInformationManagementInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\InputException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Api\Data\DeliveryInterfaceFactory;
use Yu\NovaPoshta\Model\Data\Delivery;
use Yu\NovaPoshta\Model\Delivery\AddressWriter;
use Yu\NovaPoshta\Model\Delivery\DeliveryValidator;
use Yu\NovaPoshta\Model\ResourceModel\CityLookup;
use Yu\NovaPoshta\Plugin\Checkout\SaveDeliveryOnShippingInformation;

class SaveDeliveryOnShippingInformationTest extends TestCase
{
    private DeliveryValidator&MockObject $validator;
    private AddressWriter&MockObject $addressWriter;
    private CityLookup&MockObject $cityLookup;
    private SaveDeliveryOnShippingInformation $plugin;

    protected function setUp(): void
    {
        $cart = $this->createMock(Quote::class);
        $cart->method('getStoreId')->willReturn(2);
        $cartRepository = $this->createMock(CartRepositoryInterface::class);
        $cartRepository->method('getActive')->willReturn($cart);
        $this->validator = $this->createMock(DeliveryValidator::class);
        $this->addressWriter = $this->createMock(AddressWriter::class);
        $factory = $this->createMock(DeliveryInterfaceFactory::class);
        $factory->method('create')->willReturnCallback(static fn (): Delivery => new Delivery());

        $this->cityLookup = $this->createMock(CityLookup::class);

        $this->plugin = new SaveDeliveryOnShippingInformation(
            $cartRepository,
            $this->validator,
            $this->addressWriter,
            $factory,
            $this->cityLookup
        );
    }

    public function testChoiceStoredInTheCartIsUsedWithoutExtensionAttribute(): void
    {
        $stored = new Delivery(['service_type' => 'WarehouseWarehouse', 'warehouse_ref' => 'stored']);
        $address = $this->address(null);
        $this->addressWriter->method('read')->with($address)->willReturn($stored);
        $valid = new Delivery(['service_type' => 'WarehousePostomat']);
        $this->validator->expects($this->once())->method('validate')
            ->with($stored, $this->anything(), 'Київ')
            ->willReturn($valid);
        $this->addressWriter->expects($this->once())->method('apply')->with($address, $valid, 2);

        $this->plugin->beforeSaveAddressInformation(
            $this->subject(),
            5,
            $this->information($address, 'novaposhta_to_postomat')
        );

        $this->assertSame('WarehousePostomat', $stored->getServiceType());
        $this->assertSame(0, $address->getData('save_in_address_book'));
    }

    public function testStoredChoiceOfAnotherCityIsRejected(): void
    {
        $address = $this->address(null);
        $this->addressWriter->method('read')->willReturn(new Delivery(['city_ref' => 'other-city']));
        $this->cityLookup->method('hasName')->with('other-city', 'Київ')->willReturn(false);
        $this->validator->expects($this->never())->method('validate');
        $this->addressWriter->expects($this->never())->method('apply');
        $this->expectException(InputException::class);
        $this->expectExceptionMessage('The city in the address has changed. Choose the Nova Poshta delivery again.');

        $this->plugin->beforeSaveAddressInformation(
            $this->subject(),
            5,
            $this->information($address, 'novaposhta_to_warehouse')
        );
    }

    public function testStoredChoiceOfTheAddressCityIsKept(): void
    {
        $address = $this->address(null);
        $this->addressWriter->method('read')->willReturn(new Delivery(['city_ref' => 'city']));
        $this->cityLookup->method('hasName')->with('city', 'Київ')->willReturn(true);
        $this->validator->method('validate')->willReturn(new Delivery());
        $this->addressWriter->expects($this->once())->method('apply');

        $this->plugin->beforeSaveAddressInformation(
            $this->subject(),
            5,
            $this->information($address, 'novaposhta_to_warehouse')
        );
    }

    public function testChoiceSentWithTheAddressWins(): void
    {
        $sent = new Delivery(['warehouse_ref' => 'sent']);
        $address = $this->address($sent);
        $this->addressWriter->expects($this->never())->method('read');
        $this->validator->expects($this->once())->method('validate')->with($sent)->willReturn(new Delivery());

        $this->plugin->beforeSaveAddressInformation(
            $this->subject(),
            5,
            $this->information($address, 'novaposhta_to_warehouse')
        );

        $this->assertSame('WarehouseWarehouse', $sent->getServiceType());
    }

    public function testCourierAddressMayBeSavedToTheAddressBook(): void
    {
        $address = $this->address(new Delivery());
        $address->setData('save_in_address_book', 1);
        $this->validator->method('validate')->willReturn(new Delivery());

        $this->plugin->beforeSaveAddressInformation(
            $this->subject(),
            5,
            $this->information($address, 'novaposhta_to_door')
        );

        $this->assertSame(1, $address->getData('save_in_address_book'));
    }

    public function testOtherCarrierClearsTheChoice(): void
    {
        $address = $this->address(null);
        $this->addressWriter->expects($this->once())->method('clear')->with($address);
        $this->validator->expects($this->never())->method('validate');

        $this->plugin->beforeSaveAddressInformation(
            $this->subject(),
            5,
            $this->information($address, 'flatrate', 'flatrate')
        );
    }

    public function testUnknownNovaPoshtaMethodIsRejected(): void
    {
        $this->expectException(InputException::class);

        $this->plugin->beforeSaveAddressInformation(
            $this->subject(),
            5,
            $this->information($this->address(null), 'foo')
        );
    }

    private function address(?Delivery $sent): Address&MockObject
    {
        // generated extension interfaces exist only after di:compile; the magic getter does the same job
        $extension = new DataObject(['novaposhta_delivery' => $sent]);
        $address = $this->getMockBuilder(Address::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getExtensionAttributes'])
            ->getMock();
        $address->method('getExtensionAttributes')->willReturn($extension);
        $address->setData('city', 'Київ');

        return $address;
    }

    private function information(
        Address $address,
        string $method,
        string $carrier = 'novaposhta'
    ): ShippingInformationInterface {
        $information = $this->createMock(ShippingInformationInterface::class);
        $information->method('getShippingAddress')->willReturn($address);
        $information->method('getShippingCarrierCode')->willReturn($carrier);
        $information->method('getShippingMethodCode')->willReturn($method);

        return $information;
    }

    private function subject(): ShippingInformationManagementInterface
    {
        return $this->createMock(ShippingInformationManagementInterface::class);
    }
}
