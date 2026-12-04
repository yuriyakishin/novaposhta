<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Controller\Adminhtml\InternetDocument;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Yu\NovaPoshta\Api\InternetDocumentManagementInterface;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;

/**
 * Deletes a waybill in Nova Poshta and removes the local record.
 */
class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Yu_NovaPoshta::internet_document_delete';

    public function __construct(
        Context $context,
        private readonly InternetDocumentManagementInterface $management,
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
            $document = $this->documentRepository->getById($id);
            $orderId = $document->getOrderId();
            $this->management->delete($id);
            $this->messageManager->addSuccessMessage(__('Waybill %1 deleted.', $document->getNumber()));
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
