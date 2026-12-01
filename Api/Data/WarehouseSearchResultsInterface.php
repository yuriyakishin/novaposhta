<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * @api
 */
interface WarehouseSearchResultsInterface extends SearchResultsInterface
{
    /**
     * Get items.
     *
     * @return \Yu\NovaPoshta\Api\Data\WarehouseInterface[]
     */
    public function getItems();

    /**
     * Set items.
     *
     * @param \Yu\NovaPoshta\Api\Data\WarehouseInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
