<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Controller\Adminhtml\InternetDocument;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Yu\NovaPoshta\Api\InternetDocumentManagementInterface;

/**
 * Creates a waybill in Nova Poshta from the manager's form input.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Yu_NovaPoshta::internet_document_create';

    public function __construct(
        Context $context,
        private readonly InternetDocumentManagementInterface $management,
    ) {
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): ResultInterface
    {
        $post = $this->getRequest()->getPostValue();
        $orderId = (int)($post['order_id'] ?? 0);
        $redirect = $this->resultRedirectFactory->create()->setPath('sales/order/view', ['order_id' => $orderId]);
        try {
            $request = $this->management->getDefaultRequest($orderId);
            $request->setWeight((float)$post['weight']);
            $request->setSeatsAmount(max(1, (int)$post['seats_amount']));
            $request->setWidth($this->dimension($post['width'] ?? null));
            $request->setHeight($this->dimension($post['height'] ?? null));
            $request->setLength($this->dimension($post['length'] ?? null));
            $request->setDeclaredCost((float)$post['declared_cost']);
            $request->setDescription(trim((string)$post['description']));
            $request->setPayerType((string)$post['payer_type']);
            $request->setPaymentMethod((string)$post['payment_method']);
            $request->setCodAmount(is_numeric($post['cod_amount'] ?? null) ? (float)$post['cod_amount'] : null);
            $request->setSendDate((string)$post['send_date']);
            $request->setIsAdditional(!empty($post['is_additional']));

            $document = $this->management->create($orderId, $request);
            $this->messageManager->addSuccessMessage(__('Waybill %1 created.', $document->getNumber()));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $this->resultRedirectFactory->create()
                ->setPath('novaposhta/internetDocument/new', ['order_id' => $orderId]);
        }

        return $redirect;
    }

    /**
     * Read a box dimension from the form; empty or non-positive means "not set".
     *
     * @param mixed $value
     * @return int|null
     */
    private function dimension(mixed $value): ?int
    {
        return is_numeric($value) && (int)$value > 0 ? (int)$value : null;
    }
}
