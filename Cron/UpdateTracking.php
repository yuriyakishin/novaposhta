<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Cron;

use Yu\NovaPoshta\Api\TrackingUpdaterInterface;

class UpdateTracking
{
    public function __construct(
        private readonly TrackingUpdaterInterface $trackingUpdater,
    ) {
    }

    /**
     * Refresh tracking statuses of waybills still on the way.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->trackingUpdater->updatePending();
    }
}
