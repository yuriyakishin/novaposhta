<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Block\Adminhtml\Shipment\View;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Shipment;
use Yu\NovaPoshta\Block\Adminhtml\Order\View\Delivery;

/**
 * Nova Poshta block of the admin shipment page: the waybills of this shipment.
 */
class Waybills extends Delivery
{
    /**
     * @var string
     */
    protected $_template = 'Yu_NovaPoshta::shipment/view/waybills.phtml';

    /**
     * Shipment shown on the page.
     *
     * @return Shipment|null
     */
    public function getShipment(): ?Shipment
    {
        $shipment = $this->_coreRegistry->registry('current_shipment');

        return $shipment instanceof Shipment ? $shipment : null;
    }

    /**
     * Order of the shown shipment.
     *
     * @return Order
     */
    public function getOrder()
    {
        // the shipment page does not register current_order
        if (!$this->hasOrder() && $this->getShipment() !== null) {
            $this->setOrder($this->getShipment()->getOrder());
        }

        return parent::getOrder();
    }

    /**
     * Waybills linked to this shipment or found among its tracking numbers, oldest first.
     *
     * @return \Yu\NovaPoshta\Api\Data\InternetDocumentInterface[]
     */
    public function getDocuments(): array
    {
        $shipment = $this->getShipment();
        if ($shipment === null) {
            return [];
        }
        $shipmentId = (int)$shipment->getId();
        $numbers = [];
        foreach ($shipment->getTracksCollection() as $track) {
            $numbers[] = (string)$track->getTrackNumber();
        }

        return array_values(array_filter(
            parent::getDocuments(),
            static fn ($document) => $document->getShipmentId() === $shipmentId
                || in_array($document->getNumber(), $numbers, true)
        ));
    }

    /**
     * @inheritdoc
     */
    public function getReturnShipmentId(): ?int
    {
        return $this->getShipment() === null ? null : (int)$this->getShipment()->getId();
    }

    /**
     * URL of the order page, where waybills are created.
     *
     * @return string
     */
    public function getOrderUrl(): string
    {
        return $this->getUrl('sales/order/view', ['order_id' => $this->getOrder()->getEntityId()]);
    }

    /**
     * @inheritdoc
     */
    protected function _toHtml(): string
    {
        return $this->getShipment() !== null ? parent::_toHtml() : '';
    }
}
