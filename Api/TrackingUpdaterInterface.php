<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api;

use Magento\Framework\Exception\LocalizedException;
use Yu\NovaPoshta\Api\Data\InternetDocumentInterface;

/**
 * Asks Nova Poshta for waybill statuses and stores them.
 */
interface TrackingUpdaterInterface
{
    /**
     * Refresh the tracking status of one waybill now.
     *
     * @param int $internetDocumentId
     * @return InternetDocumentInterface
     * @throws LocalizedException
     */
    public function update(int $internetDocumentId): InternetDocumentInterface;

    /**
     * Every waybill still being tracked; failures are logged, never thrown.
     *
     * @param callable(int): void|null $progress receives the number of waybills checked so far
     * @return int waybills checked
     */
    public function updatePending(?callable $progress = null): int;
}
