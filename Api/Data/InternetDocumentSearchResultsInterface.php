<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * @api
 */
interface InternetDocumentSearchResultsInterface extends SearchResultsInterface
{
    /**
     * Get items.
     *
     * @return \Yu\NovaPoshta\Api\Data\InternetDocumentInterface[]
     */
    public function getItems();

    /**
     * Set items.
     *
     * @param \Yu\NovaPoshta\Api\Data\InternetDocumentInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
