<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

use Magento\Framework\Exception\LocalizedException;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterface;
use Yu\NovaPoshta\Api\Data\InternetDocumentRequestInterface;

/**
 * Creates and deletes Nova Poshta waybills of orders.
 *
 * @api
 */
interface InternetDocumentManagementInterface
{
    /**
     * Waybill parameters prefilled from the order and the settings.
     *
     * @param int $orderId
     * @return \Yu\NovaPoshta\Api\Data\InternetDocumentRequestInterface
     * @throws LocalizedException
     */
    public function getDefaultRequest(int $orderId): InternetDocumentRequestInterface;

    /**
     * Creates the waybill in Nova Poshta, stores it, adds a shipment with the number and keeps the PDF.
     *
     * @param int $orderId
     * @param \Yu\NovaPoshta\Api\Data\InternetDocumentRequestInterface|null $request null — the defaults
     * @return \Yu\NovaPoshta\Api\Data\InternetDocumentInterface
     * @throws LocalizedException with a message for the manager
     */
    public function create(int $orderId, ?InternetDocumentRequestInterface $request = null): InternetDocumentInterface;

    /**
     * Deletes the waybill in Nova Poshta, then its tracking number, PDF and record here.
     *
     * @param int $internetDocumentId
     * @return void
     * @throws LocalizedException with a message for the manager
     */
    public function delete(int $internetDocumentId): void;
}
