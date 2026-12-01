<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Controller\Adminhtml\InternetDocument;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory;
use Magento\Ui\Component\MassAction\Filter;
use Yu\NovaPoshta\Api\InternetDocumentManagementInterface;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;
use Yu\NovaPoshta\Model\Carrier;

/**
 * Waybills with default parameters for the selected orders; orders that already have one are skipped.
 */
class MassCreate extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Yu_NovaPoshta::internet_document_create';
    private const MAX_ERRORS_SHOWN = 20;

    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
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
        $created = [];
        $errors = [];
        $skipped = 0;
        try {
            $orders = $this->filter->getCollection($this->collectionFactory->create());
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $this->resultRedirectFactory->create()->setPath('sales/order/index');
        }
        foreach ($orders as $order) {
            $orderId = (int)$order->getEntityId();
            if (!str_starts_with((string)$order->getShippingMethod(), Carrier::CODE . '_')
                || $this->documentRepository->getByOrderId($orderId) !== []
            ) {
                $skipped++;
                continue;
            }
            try {
                $created[] = $this->management->create($orderId)->getNumber();
            } catch (LocalizedException $e) {
                $errors[] = sprintf('%s: %s', $order->getIncrementId(), $e->getMessage());
            }
        }

        if ($created !== []) {
            $this->messageManager->addSuccessMessage(__('Waybills created: %1.', implode(', ', $created)));
        }
        if ($skipped > 0) {
            $this->messageManager->addNoticeMessage(
                __('%1 order(s) skipped: not Nova Poshta or a waybill already exists.', $skipped)
            );
        }
        foreach (array_slice($errors, 0, self::MAX_ERRORS_SHOWN) as $error) {
            $this->messageManager->addErrorMessage($error);
        }

        return $this->resultRedirectFactory->create()->setPath('sales/order/index');
    }
}
