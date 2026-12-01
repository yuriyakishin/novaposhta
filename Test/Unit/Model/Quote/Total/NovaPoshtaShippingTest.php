<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Model\Quote\Total;

use Magento\Framework\DataObject;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Api\Data\ShippingInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Total;
use Magento\Quote\Model\Quote\Payment;
use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Model\Quote\Total\NovaPoshtaShipping;

class NovaPoshtaShippingTest extends TestCase
{
    private const METHOD = 'novaposhta_novaposhta_to_warehouse';

    public function testCashOnDeliveryRemovesDeliveryFromTheTotal(): void
    {
        $address = $this->address(Address::TYPE_SHIPPING);
        $total = $this->total();

        $this->collect($address, $total, self::METHOD, 'novaposhta_cod');

        $this->assertSame(0, $total->getTotalAmount('shipping'));
        $this->assertSame(0, $total->getBaseTotalAmount('shipping'));
        $this->assertSame(0, $total->getShippingAmount());
        $this->assertSame(0, $address->getShippingAmount());
        $this->assertSame(0, $address->getBaseShippingAmount());
        $this->assertSame(80.0, $address->getData('novaposhta_carrier_cost'));
    }

    public function testOnlinePaymentKeepsDelivery(): void
    {
        $address = $this->address(Address::TYPE_SHIPPING);
        $total = $this->total();

        $this->collect($address, $total, self::METHOD, 'checkmo');

        $this->assertSame(80.0, $total->getTotalAmount('shipping'));
        $this->assertSame(80.0, $total->getShippingAmount());
        $this->assertSame(80.0, $address->getShippingAmount());
        $this->assertSame(80.0, $address->getData('novaposhta_carrier_cost'));
    }

    public function testOtherCarrierClearsTheTariff(): void
    {
        $address = $this->address(Address::TYPE_SHIPPING);
        $address->setData('novaposhta_carrier_cost', 80.0);
        $total = $this->total();

        $this->collect($address, $total, 'flatrate_flatrate', 'novaposhta_cod');

        $this->assertNull($address->getData('novaposhta_carrier_cost'));
        $this->assertSame(80.0, $total->getShippingAmount());
    }

    public function testBillingAddressIsLeftAlone(): void
    {
        $address = $this->address(Address::TYPE_BILLING);
        $total = $this->total();

        $this->collect($address, $total, self::METHOD, 'novaposhta_cod');

        $this->assertSame(80.0, $total->getShippingAmount());
        $this->assertNull($address->getData('novaposhta_carrier_cost'));
    }

    public function testAddressWithoutItemsIsLeftAlone(): void
    {
        $address = $this->address(Address::TYPE_SHIPPING);
        $total = $this->total();

        $this->collect($address, $total, self::METHOD, 'novaposhta_cod', []);

        $this->assertSame(80.0, $total->getShippingAmount());
    }

    private function collect(
        Address $address,
        Total $total,
        string $method,
        string $paymentMethod,
        array $items = ['item']
    ): void {
        $shipping = $this->createMock(ShippingInterface::class);
        $shipping->method('getAddress')->willReturn($address);
        $shipping->method('getMethod')->willReturn($method);
        $assignment = $this->createMock(ShippingAssignmentInterface::class);
        $assignment->method('getShipping')->willReturn($shipping);
        $assignment->method('getItems')->willReturn($items);
        $payment = $this->createMock(Payment::class);
        $payment->method('getMethod')->willReturn($paymentMethod);
        $quote = $this->createMock(Quote::class);
        $quote->method('getPayment')->willReturn($payment);

        (new NovaPoshtaShipping())->collect($quote, $assignment, $total);
    }

    private function address(string $type): Address
    {
        $rate = new DataObject(['novaposhta_carrier_cost' => 80.0]);
        $address = $this->getMockBuilder(Address::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getShippingRateByCode'])
            ->getMock();
        $address->method('getShippingRateByCode')->willReturn($rate);
        $address->setData(['address_type' => $type, 'shipping_amount' => 80.0, 'base_shipping_amount' => 80.0]);

        return $address;
    }

    private function total(): Total
    {
        $total = new Total([], $this->createMock(Json::class));
        $total->setTotalAmount('shipping', 80.0);
        $total->setBaseTotalAmount('shipping', 80.0);
        $total->setShippingAmount(80.0);
        $total->setBaseShippingAmount(80.0);

        return $total;
    }
}
