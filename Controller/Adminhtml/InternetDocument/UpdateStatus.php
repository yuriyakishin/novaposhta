<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Controller\Adminhtml\InternetDocument;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;
use Yu\NovaPoshta\Api\TrackingUpdaterInterface;

/**
 * Fetches the current tracking status for one waybill on demand.
 */
class UpdateStatus extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Yu_NovaPoshta::internet_document_print';

    public function __construct(
        Context $context,
        private readonly TrackingUpdaterInterface $trackingUpdater,
        private readonly InternetDocumentRepositoryInterface $documentRepository,
    ) {
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): ResultInterface
    {
        $id = (int)$this->getRequest()->getParam('id');
        $orderId = 0;
        try {
            $orderId = $this->documentRepository->getById($id)->getOrderId();
            $document = $this->trackingUpdater->update($id);
            $this->messageManager->addSuccessMessage(__(
                'Waybill %1: %2',
                $document->getNumber(),
                $document->getStatusText() ?? __('no status yet')
            ));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        $shipmentId = (int)$this->getRequest()->getParam('shipment_id');
        if ($shipmentId > 0) {
            return $this->resultRedirectFactory->create()
                ->setPath('adminhtml/order_shipment/view', ['shipment_id' => $shipmentId]);
        }

        return $orderId > 0
            ? $this->resultRedirectFactory->create()->setPath('sales/order/view', ['order_id' => $orderId])
            : $this->resultRedirectFactory->create()->setPath('sales/order/index');
    }
}
