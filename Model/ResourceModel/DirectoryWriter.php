<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Yu\NovaPoshtaApi\Model\Warehouse;

/**
 * Bulk SQL for the directory tables.
 */
class DirectoryWriter
{
    public const CITY_TABLE = 'novaposhta_city';
    public const WAREHOUSE_TABLE = 'novaposhta_warehouse';

    public function __construct(
        private readonly ResourceConnection $resource,
    ) {
    }

    /**
     * Number of rows in a directory table.
     *
     * @param string $table
     * @return int
     */
    public function count(string $table): int
    {
        $connection = $this->resource->getConnection();

        return (int)$connection->fetchOne(
            $connection->select()->from($this->resource->getTableName($table), ['COUNT(*)'])
        );
    }

    /**
     * Number of cities with at least one selectable point.
     *
     * @return int
     */
    public function countCitiesWithWarehouses(): int
    {
        $connection = $this->resource->getConnection();

        return (int)$connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(self::CITY_TABLE), ['COUNT(*)'])
                ->where('warehouse_count > 0')
        );
    }

    /**
     * Number of points customers can choose (working and not denied).
     *
     * @return int
     */
    public function countSelectableWarehouses(): int
    {
        $connection = $this->resource->getConnection();

        return (int)$connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(self::WAREHOUSE_TABLE), ['COUNT(*)'])
                ->where('status = ?', Warehouse::STATUS_WORKING)
                ->where('deny_to_select = 0')
        );
    }

    /**
     * Insert or update rows by Ref.
     *
     * @param string $table
     * @param list<array<string, mixed>> $rows every row has the same keys, including "ref"
     * @return void
     */
    public function upsert(string $table, array $rows): void
    {
        if ($rows === []) {
            return;
        }
        $update = array_values(array_diff(array_keys($rows[0]), ['ref']));
        $this->resource->getConnection()->insertOnDuplicate($this->resource->getTableName($table), $rows, $update);
    }

    /**
     * Delete rows the last import did not touch.
     *
     * @param string $table
     * @param string $timestamp
     * @return int
     */
    public function deleteOlderThan(string $table, string $timestamp): int
    {
        return $this->resource->getConnection()->delete(
            $this->resource->getTableName($table),
            ['updated_at < ?' => $timestamp]
        );
    }

    /**
     * Recount selectable points of every city.
     *
     * @return void
     */
    public function recalculateWarehouseCount(): void
    {
        $connection = $this->resource->getConnection();
        $counts = $connection->select()
            ->from($this->resource->getTableName(self::WAREHOUSE_TABLE), ['city_ref', 'cnt' => 'COUNT(*)'])
            ->where('status = ?', Warehouse::STATUS_WORKING)
            ->where('deny_to_select = 0')
            ->group('city_ref');

        $connection->query(sprintf(
            'UPDATE %s AS c LEFT JOIN (%s) AS w ON w.city_ref = c.ref SET c.warehouse_count = COALESCE(w.cnt, 0)',
            $connection->quoteIdentifier($this->resource->getTableName(self::CITY_TABLE)),
            $counts->assemble()
        ));
    }
}
