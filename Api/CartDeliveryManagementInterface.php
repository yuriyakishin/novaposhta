<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

use Yu\NovaPoshta\Api\Data\DeliveryInterface;

/**
 * The Nova Poshta choice of a customer's cart, for storefronts that do not use the Luma shipping step.
 *
 * @api
 */
interface CartDeliveryManagementInterface
{
    /**
     * Delivery choice stored in the cart shipping address.
     *
     * @param int $cartId
     * @return \Yu\NovaPoshta\Api\Data\DeliveryInterface|null
     */
    public function get(int $cartId): ?DeliveryInterface;

    /**
     * Checks the choice, stores it in the shipping address and asks for new rates.
     *
     * @param int $cartId
     * @param \Yu\NovaPoshta\Api\Data\DeliveryInterface $delivery
     * @return \Yu\NovaPoshta\Api\Data\DeliveryInterface the stored choice
     * @throws \Magento\Framework\Exception\InputException with a message for the customer
     */
    public function set(int $cartId, DeliveryInterface $delivery): DeliveryInterface;
}
