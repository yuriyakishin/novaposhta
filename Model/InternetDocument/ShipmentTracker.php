<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\InternetDocument;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Sales\Api\Data\ShipmentTrackCreationInterfaceFactory;
use Magento\Sales\Api\ShipOrderInterface;
use Magento\Sales\Api\ShipmentTrackRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Shipment\TrackFactory;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterface;
use Yu\NovaPoshta\Model\Carrier;
use Yu\NovaPoshta\Model\Config;

/**
 * Puts the waybill number into a Magento shipment, so the customer gets the usual shipment email.
 */
class ShipmentTracker
{
    public function __construct(
        private readonly ShipOrderInterface $shipOrder,
        private readonly ShipmentTrackCreationInterfaceFactory $trackCreationFactory,
        private readonly TrackFactory $trackFactory,
        private readonly ShipmentTrackRepositoryInterface $trackRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly Config $config,
    ) {
    }

    /**
     * Add the waybill number as a track to the order shipment, creating it when needed.
     *
     * @param Order $order
     * @param InternetDocumentInterface $document
     * @return int|null shipment ID; null when the order has nothing to ship and no shipment yet
     */
    public function attach(Order $order, InternetDocumentInterface $document): ?int
    {
        $storeId = (int)$order->getStoreId();
        $title = (string)$order->getShippingDescription();
        if ($order->canShip()) {
            $track = $this->trackCreationFactory->create();
            $track->setCarrierCode(Carrier::CODE);
            $track->setTitle($title);
            $track->setTrackNumber($document->getNumber());

            return (int)$this->shipOrder->execute(
                (int)$order->getEntityId(),
                [],
                $this->config->isCustomerNotified($storeId),
                false,
                null,
                [$track]
            );
        }

        // fully shipped already: add the number to the latest shipment
        $shipment = $order->getShipmentsCollection()->getLastItem();
        if (!$shipment->getId()) {
            return null;
        }
        $track = $this->trackFactory->create();
        $track->setCarrierCode(Carrier::CODE);
        $track->setTitle($title);
        $track->setTrackNumber($document->getNumber());
        $track->setOrderId((int)$order->getEntityId());
        $track->setParentId((int)$shipment->getId());
        $this->trackRepository->save($track);

        return (int)$shipment->getId();
    }

    /**
     * Remove the waybill tracking number from the order shipments.
     *
     * @param InternetDocumentInterface $document
     * @return void
     */
    public function detach(InternetDocumentInterface $document): void
    {
        $criteria = $this->searchCriteriaBuilder
            ->addFilter('order_id', $document->getOrderId())
            ->addFilter('track_number', $document->getNumber())
            ->create();
        foreach ($this->trackRepository->getList($criteria)->getItems() as $track) {
            $this->trackRepository->delete($track);
        }
    }
}
