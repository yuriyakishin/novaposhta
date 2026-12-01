<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Controller\Adminhtml\InternetDocument;

/**
 * One PDF with the labels of all selected orders.
 */
class MassPrintMarkings extends MassPrintDocuments
{
    /**
     * One PDF with the markings.
     *
     * @param list<int> $ids
     * @return string
     */
    protected function print(array $ids): string
    {
        return $this->printService->printMarkings($ids);
    }
}
