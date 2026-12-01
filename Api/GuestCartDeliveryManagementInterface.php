<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

use Yu\NovaPoshta\Api\Data\DeliveryInterface;

/**
 * The Nova Poshta choice of a guest cart.
 *
 * @api
 */
interface GuestCartDeliveryManagementInterface
{
    /**
     * Delivery choice stored in the guest cart shipping address.
     *
     * @param string $cartId masked cart ID
     * @return \Yu\NovaPoshta\Api\Data\DeliveryInterface|null
     */
    public function get(string $cartId): ?DeliveryInterface;

    /**
     * Validate and store the delivery choice in the guest cart shipping address.
     *
     * @param string $cartId masked cart ID
     * @param \Yu\NovaPoshta\Api\Data\DeliveryInterface $delivery
     * @return \Yu\NovaPoshta\Api\Data\DeliveryInterface the stored choice
     * @throws \Magento\Framework\Exception\InputException with a message for the customer
     */
    public function set(string $cartId, DeliveryInterface $delivery): DeliveryInterface;
}
