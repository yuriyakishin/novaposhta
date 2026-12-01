<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Api\Data;

/**
 * Outcome of one directory import run.
 */
interface ImportResultInterface
{
    /**
     * Rows received from the API and written.
     *
     * @return int
     */
    public function getSaved(): int;

    /**
     * Rows removed because the API no longer returns them.
     *
     * @return int
     */
    public function getDeleted(): int;

    /**
     * Seconds.
     *
     * @return float
     */
    public function getDuration(): float;

    /**
     * False when stale rows were kept because the answer looked incomplete.
     *
     * @return bool
     */
    public function isCleanupDone(): bool;
}
