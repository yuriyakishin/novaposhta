<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\Directory;

use Magento\Framework\FlagManager;
use Yu\NovaPoshta\Model\ResourceModel\DirectoryWriter;

/**
 * Directory state for the admin: counts and the last import of each kind.
 */
class DirectoryStatus
{
    public function __construct(
        private readonly FlagManager $flagManager,
        private readonly DirectoryWriter $writer,
    ) {
    }

    /**
     * Result of the last import of the type.
     *
     * @param string $type
     * @return array<string, mixed> keys: saved, deleted, duration, cleanup_done, finished_at, error, failed_at
     */
    public function getLastImport(string $type): array
    {
        $data = $this->flagManager->getFlagData(DirectoryImport::FLAG_CODE);

        return is_array($data) && is_array($data[$type] ?? null) ? $data[$type] : [];
    }

    /**
     * Cities with at least one selectable point.
     *
     * @return int
     */
    public function getCityCount(): int
    {
        return $this->writer->countCitiesWithWarehouses();
    }

    /**
     * Number of points customers can choose (working and not denied).
     *
     * @return int
     */
    public function getSelectableWarehouseCount(): int
    {
        return $this->writer->countSelectableWarehouses();
    }
}
