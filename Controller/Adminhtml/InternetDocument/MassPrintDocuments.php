<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Controller\Adminhtml\InternetDocument;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory;
use Magento\Ui\Component\MassAction\Filter;
use Yu\NovaPoshta\Api\InternetDocumentPrintInterface;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;

/**
 * One PDF with the waybills of all selected orders.
 */
class MassPrintDocuments extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Yu_NovaPoshta::internet_document_print';

    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
        private readonly InternetDocumentRepositoryInterface $documentRepository,
        protected readonly InternetDocumentPrintInterface $printService,
        private readonly FileFactory $fileFactory,
    ) {
        parent::__construct($context);
    }

    /**
     * @inheritdoc
     */
    public function execute(): ResponseInterface|ResultInterface
    {
        try {
            $ids = $this->collectDocumentIds();
            if ($ids === []) {
                throw new LocalizedException(__('The selected orders have no Nova Poshta waybills.'));
            }

            return $this->fileFactory->create(
                'waybills-' . date('Ymd-His') . '.pdf',
                $this->print($ids),
                DirectoryList::VAR_DIR,
                'application/pdf'
            );
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $this->resultRedirectFactory->create()->setPath('sales/order/index');
        }
    }

    /**
     * One PDF with the waybills.
     *
     * @param list<int> $ids
     * @return string
     */
    protected function print(array $ids): string
    {
        return $this->printService->printDocuments($ids);
    }

    /**
     * IDs of all waybills of the orders selected in the grid.
     *
     * @return list<int>
     * @throws LocalizedException
     */
    private function collectDocumentIds(): array
    {
        $ids = [];
        foreach ($this->filter->getCollection($this->collectionFactory->create()) as $order) {
            foreach ($this->documentRepository->getByOrderId((int)$order->getEntityId()) as $document) {
                $ids[] = (int)$document->getId();
            }
        }

        return $ids;
    }
}
