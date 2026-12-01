<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Delivery;

use Magento\Framework\DataObject;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;
use Yu\NovaPoshta\Api\Data\DeliveryInterface;
use Yu\NovaPoshta\Api\OrderDeliveryReaderInterface;

/**
 * Reads the Nova Poshta delivery choice from the order's shipping address extension columns.
 */
class OrderDeliveryReader implements OrderDeliveryReaderInterface
{
    public function __construct(
        private readonly AddressWriter $addressWriter,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function read(OrderInterface $order): ?DeliveryInterface
    {
        $address = $order instanceof Order ? $order->getShippingAddress() : null;

        return $address instanceof DataObject ? $this->addressWriter->read($address) : null;
    }
}
