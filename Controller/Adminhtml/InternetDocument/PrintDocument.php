<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Controller\Adminhtml\InternetDocument;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Yu\NovaPoshta\Api\InternetDocumentPrintInterface;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;

/**
 * Sends the waybill PDF to the browser.
 */
class PrintDocument extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Yu_NovaPoshta::internet_document_print';

    public function __construct(
        Context $context,
        private readonly InternetDocumentPrintInterface $printService,
        private readonly InternetDocumentRepositoryInterface $documentRepository,
        private readonly FileFactory $fileFactory,
    ) {
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): ResponseInterface|ResultInterface
    {
        $id = (int)$this->getRequest()->getParam('id');
        try {
            $number = $this->documentRepository->getById($id)->getNumber();

            return $this->fileFactory->create(
                'waybill-' . $number . '.pdf',
                $this->printService->printDocuments([$id]),
                DirectoryList::VAR_DIR,
                'application/pdf'
            );
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $this->resultRedirectFactory->create()->setRefererUrl();
        }
    }
}
