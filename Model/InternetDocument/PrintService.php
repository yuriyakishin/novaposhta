<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\InternetDocument;

use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Api\OrderRepositoryInterface;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterface;
use Yu\NovaPoshta\Api\InternetDocumentPrintInterface;
use Yu\NovaPoshta\Api\InternetDocumentRepositoryInterface;
use Yu\NovaPoshta\Model\Api\NovaPoshtaProvider;
use Yu\NovaPoshta\Model\Config;
use Yu\NovaPoshtaApi\Enum\MarkingType;
use Yu\NovaPoshtaApi\Exception\NovaPoshtaException;
use Yu\NovaPoshtaApi\NovaPoshta;

/**
 * Downloads waybill and label PDFs from Nova Poshta; serves single-document PDFs from the local cache.
 */
class PrintService implements InternetDocumentPrintInterface
{
    public function __construct(
        private readonly InternetDocumentRepositoryInterface $documentRepository,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly PdfStorage $pdfStorage,
        private readonly NovaPoshtaProvider $novaPoshtaProvider,
        private readonly Config $config,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function printDocuments(array $internetDocumentIds): string
    {
        $documents = $this->load($internetDocumentIds);
        if (count($documents) === 1) {
            $stored = $this->pdfStorage->load($documents[0]->getRef());
            if ($stored !== null) {
                return $stored;
            }
        }
        try {
            $pdf = $this->client($documents)->internetDocument()->printDocuments($this->refs($documents));
        } catch (NovaPoshtaException $e) {
            throw new LocalizedException(__('Nova Poshta did not return the waybill PDF: %1', $e->getMessage()), $e);
        }
        if (count($documents) === 1) {
            $this->pdfStorage->save($documents[0]->getRef(), $pdf);
        }

        return $pdf;
    }

    /**
     * @inheritdoc
     */
    public function printMarkings(array $internetDocumentIds, ?string $markingType = null): string
    {
        $documents = $this->load($internetDocumentIds);
        $storeId = $this->storeId($documents[0]);
        $type = MarkingType::tryFrom((string)($markingType ?? $this->config->getMarkingType($storeId)))
            ?? MarkingType::M100x100;
        try {
            return $this->client($documents)->internetDocument()->printMarkings($this->refs($documents), $type);
        } catch (NovaPoshtaException $e) {
            throw new LocalizedException(__('Nova Poshta did not return the labels: %1', $e->getMessage()), $e);
        }
    }

    /**
     * Waybills by IDs; at least one must exist.
     *
     * @param list<int> $ids
     * @return non-empty-list<InternetDocumentInterface>
     * @throws LocalizedException
     */
    private function load(array $ids): array
    {
        $documents = [];
        foreach (array_unique(array_map('intval', $ids)) as $id) {
            $documents[] = $this->documentRepository->getById($id);
        }
        if ($documents === []) {
            throw new LocalizedException(__('Choose waybills to print.'));
        }

        return $documents;
    }

    /**
     * Nova Poshta Refs of the waybills.
     *
     * @param list<InternetDocumentInterface> $documents
     * @return list<string>
     */
    private function refs(array $documents): array
    {
        return array_map(static fn (InternetDocumentInterface $document): string => $document->getRef(), $documents);
    }

    /**
     * Waybills of one print job are printed with the key of the first order's store.
     *
     * @param non-empty-list<InternetDocumentInterface> $documents
     * @return NovaPoshta
     */
    private function client(array $documents): NovaPoshta
    {
        return $this->novaPoshtaProvider->forStore($this->storeId($documents[0]));
    }

    /**
     * Store of the waybill order.
     *
     * @param InternetDocumentInterface $document
     * @return int
     */
    private function storeId(InternetDocumentInterface $document): int
    {
        return (int)$this->orderRepository->get($document->getOrderId())->getStoreId();
    }
}
