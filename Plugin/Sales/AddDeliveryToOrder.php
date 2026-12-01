<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Plugin\Sales;

use Magento\Framework\DataObject;
use Magento\Sales\Api\Data\OrderAddressInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Yu\NovaPoshta\Api\Data\DeliveryInterface;
use Yu\NovaPoshta\Model\Delivery\AddressWriter;

/**
 * Shows the customer's choice as an extension attribute of the order shipping address, e.g. in GET /V1/orders/:id.
 */
class AddDeliveryToOrder
{
    public function __construct(
        private readonly AddressWriter $addressWriter,
    ) {
    }

    /**
     * Add the delivery choice to the shipping address of a loaded order.
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderInterface $result
     * @return OrderInterface
     */
    public function afterGet(OrderRepositoryInterface $subject, OrderInterface $result): OrderInterface
    {
        $this->addDelivery($result);

        return $result;
    }

    /**
     * Add the delivery choice to the shipping addresses of loaded orders.
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderSearchResultInterface $result
     * @return OrderSearchResultInterface
     */
    public function afterGetList(
        OrderRepositoryInterface $subject,
        OrderSearchResultInterface $result
    ): OrderSearchResultInterface {
        foreach ($result->getItems() as $order) {
            $this->addDelivery($order);
        }

        return $result;
    }

    /**
     * Set the delivery extension attribute on every copy of the order shipping address.
     *
     * @param OrderInterface $order
     * @return void
     */
    private function addDelivery(OrderInterface $order): void
    {
        $addresses = [];
        foreach ((array)$order->getAddresses() as $address) {
            if ($address->getAddressType() === 'shipping') {
                $addresses[] = $address;
            }
        }
        // shipping assignments may hold their own copy of the address, loaded with another order instance
        foreach ((array)$order->getExtensionAttributes()?->getShippingAssignments() as $assignment) {
            $address = $assignment->getShipping()?->getAddress();
            if ($address !== null) {
                $addresses[] = $address;
            }
        }
        foreach ($addresses as $address) {
            $delivery = $address instanceof DataObject ? $this->addressWriter->read($address) : null;
            if ($delivery !== null) {
                $this->setDelivery($address, $delivery);
            }
        }
    }

    /**
     * Set the delivery extension attribute on one address.
     *
     * @param OrderAddressInterface $address
     * @param DeliveryInterface $delivery
     * @return void
     */
    private function setDelivery(OrderAddressInterface $address, DeliveryInterface $delivery): void
    {
        $address->getExtensionAttributes()?->setNovaposhtaDelivery($delivery);
    }
}
