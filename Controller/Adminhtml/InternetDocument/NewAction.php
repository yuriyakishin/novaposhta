<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Controller\Adminhtml\InternetDocument;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Result\PageFactory;
use Yu\NovaPoshta\Api\InternetDocumentManagementInterface;

/**
 * Opens the create-waybill form for an order.
 */
class NewAction extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Yu_NovaPoshta::internet_document_create';

    public function __construct(
        Context $context,
        private readonly PageFactory $pageFactory,
        private readonly InternetDocumentManagementInterface $management,
    ) {
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): ResultInterface
    {
        $orderId = (int)$this->getRequest()->getParam('order_id');
        try {
            // fails early for orders without Nova Poshta delivery
            $this->management->getDefaultRequest($orderId);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $this->resultRedirectFactory->create()->setPath('sales/order/view', ['order_id' => $orderId]);
        }
        $page = $this->pageFactory->create();
        $page->setActiveMenu('Magento_Sales::sales_order');
        $page->getConfig()->getTitle()->prepend(__('Create Nova Poshta Waybill'));

        return $page;
    }
}
