<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

use Magento\Sales\Api\Data\OrderInterface;
use Yu\NovaPoshta\Api\Data\DeliveryInterface;

/**
 * The Nova Poshta choice stored in an order, for templates, GraphQL and integrations.
 *
 * @api
 */
interface OrderDeliveryReaderInterface
{
    /**
     * Delivery choice stored in the order shipping address.
     *
     * @param \Magento\Sales\Api\Data\OrderInterface $order
     * @return \Yu\NovaPoshta\Api\Data\DeliveryInterface|null null when the order is not shipped by Nova Poshta
     */
    public function read(OrderInterface $order): ?DeliveryInterface;
}
