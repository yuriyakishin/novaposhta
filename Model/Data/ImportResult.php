<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Data;

use Yu\NovaPoshta\Api\Data\ImportResultInterface;

class ImportResult implements ImportResultInterface
{
    public function __construct(
        private readonly int $saved,
        private readonly int $deleted,
        private readonly float $duration,
        private readonly bool $cleanupDone,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getSaved(): int
    {
        return $this->saved;
    }

    /**
     * @inheritdoc
     */
    public function getDeleted(): int
    {
        return $this->deleted;
    }

    /**
     * @inheritdoc
     */
    public function getDuration(): float
    {
        return $this->duration;
    }

    /**
     * @inheritdoc
     */
    public function isCleanupDone(): bool
    {
        return $this->cleanupDone;
    }
}
