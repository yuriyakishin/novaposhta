<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Plugin\Quote;

use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\Quote\Model\Quote\Payment;
use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Plugin\Quote\KeepCodShippingFree;

class KeepCodShippingFreeTest extends TestCase
{
    private KeepCodShippingFree $plugin;

    protected function setUp(): void
    {
        $this->plugin = new KeepCodShippingFree();
    }

    public function testCashOnDeliveryKeepsNovaPoshtaShippingAtZero(): void
    {
        $address = $this->address('novaposhta_novaposhta_to_postomat', 'novaposhta_cod');

        $this->assertTrue($this->plugin->afterRequestShippingRates($address, true));
        $this->assertSame(0, $address->getData('shipping_amount'));
        $this->assertSame(0, $address->getData('base_shipping_amount'));
    }

    public function testItemRatesAreLeftAlone(): void
    {
        $address = $this->address('novaposhta_novaposhta_to_postomat', 'novaposhta_cod');

        $this->plugin->afterRequestShippingRates($address, true, $this->createMock(AbstractItem::class));

        $this->assertSame(2.53, $address->getData('shipping_amount'));
    }

    public function testOnlinePaymentKeepsTheRate(): void
    {
        $address = $this->address('novaposhta_novaposhta_to_postomat', 'checkmo');

        $this->plugin->afterRequestShippingRates($address, true);

        $this->assertSame(2.53, $address->getData('shipping_amount'));
    }

    public function testOtherCarrierKeepsTheRate(): void
    {
        $address = $this->address('flatrate_flatrate', 'novaposhta_cod');

        $this->plugin->afterRequestShippingRates($address, false);

        $this->assertSame(2.53, $address->getData('shipping_amount'));
    }

    public function testAddressWithoutCartIsLeftAlone(): void
    {
        $address = $this->getMockBuilder(Address::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getQuote'])
            ->getMock();
        $address->method('getQuote')->willReturn(null);
        $address->setData(['shipping_amount' => 2.53]);

        $this->plugin->afterRequestShippingRates($address, true);

        $this->assertSame(2.53, $address->getData('shipping_amount'));
    }

    private function address(string $shippingMethod, string $paymentMethod): Address
    {
        $payment = $this->createMock(Payment::class);
        $payment->method('getMethod')->willReturn($paymentMethod);
        $quote = $this->createMock(Quote::class);
        $quote->method('getPayment')->willReturn($payment);
        $address = $this->getMockBuilder(Address::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getQuote'])
            ->getMock();
        $address->method('getQuote')->willReturn($quote);
        $address->setData([
            'address_type' => Address::TYPE_SHIPPING,
            'shipping_method' => $shippingMethod,
            'shipping_amount' => 2.53,
            'base_shipping_amount' => 2.53,
        ]);

        return $address;
    }
}
