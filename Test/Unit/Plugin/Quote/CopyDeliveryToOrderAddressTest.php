<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Plugin\Quote;

use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\ToOrderAddress;
use Magento\Sales\Model\Order\Address as OrderAddress;
use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Model\Delivery\AddressFields;
use Yu\NovaPoshta\Plugin\Quote\CopyDeliveryToOrderAddress;

/**
 * The core converter sets only fields that have setters, so the choice columns were lost on order placement.
 */
class CopyDeliveryToOrderAddressTest extends TestCase
{
    public function testEveryChoiceColumnReachesTheOrderAddress(): void
    {
        $data = [];
        foreach (AddressFields::ALL as $column) {
            $data[$column] = 'value of ' . $column;
        }
        $quoteAddress = $this->getMockBuilder(Address::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $quoteAddress->setData($data);
        $orderAddress = $this->orderAddress();

        $result = (new CopyDeliveryToOrderAddress())
            ->afterConvert($this->createMock(ToOrderAddress::class), $orderAddress, $quoteAddress);

        $this->assertSame($orderAddress, $result);
        foreach ($data as $column => $value) {
            $this->assertSame($value, $orderAddress->getData($column), $column);
        }
    }

    public function testEmptyColumnsDoNotOverwrite(): void
    {
        $quoteAddress = $this->getMockBuilder(Address::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $orderAddress = $this->orderAddress();
        $orderAddress->setData(AddressFields::CITY_REF, 'kept');

        (new CopyDeliveryToOrderAddress())
            ->afterConvert($this->createMock(ToOrderAddress::class), $orderAddress, $quoteAddress);

        $this->assertSame('kept', $orderAddress->getData(AddressFields::CITY_REF));
    }

    private function orderAddress(): OrderAddress
    {
        return $this->getMockBuilder(OrderAddress::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
    }
}
