<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

use Magento\Framework\Exception\LocalizedException;

/**
 * Waybill and label PDFs for the admin; the Nova Poshta print links are never shown.
 */
interface InternetDocumentPrintInterface
{
    /**
     * One waybill comes from the stored file, several — in one Nova Poshta request.
     *
     * @param list<int> $internetDocumentIds
     * @return string PDF bytes
     * @throws LocalizedException
     */
    public function printDocuments(array $internetDocumentIds): string;

    /**
     * PDF with markings of the waybills.
     *
     * @param list<int> $internetDocumentIds
     * @param string|null $markingType MarkingType value; null — the setting
     * @return string PDF bytes
     * @throws LocalizedException
     */
    public function printMarkings(array $internetDocumentIds, ?string $markingType = null): string;
}
