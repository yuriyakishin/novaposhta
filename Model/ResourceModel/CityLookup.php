<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Yu\NovaPoshta\Model\Search\QueryNormalizer;

/**
 * Light city queries for the carrier, the checkout and the settings, without loading models.
 */
class CityLookup
{
    /**
     * Nova Poshta settlement type of a town, as the directory stores it.
     */
    public const TYPE_TOWN = 'місто';

    public function __construct(
        private readonly ResourceConnection $resource,
    ) {
    }

    /**
     * The city exists and has at least one selectable point.
     *
     * @param string $ref
     * @return bool
     */
    public function isSelectable(string $ref): bool
    {
        $connection = $this->resource->getConnection();

        return $connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(DirectoryWriter::CITY_TABLE), ['city_id'])
                ->where('ref = ?', $ref)
                ->where('warehouse_count > 0')
                ->limit(1)
        ) !== false;
    }

    /**
     * The selectable city with this Ref is called exactly this, in either language.
     *
     * @param string $ref
     * @param string $name
     * @return bool
     */
    public function hasName(string $ref, string $name): bool
    {
        $variants = QueryNormalizer::variants($name);
        if ($variants === []) {
            return false;
        }
        $connection = $this->resource->getConnection();

        return $connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(DirectoryWriter::CITY_TABLE), ['city_id'])
                ->where('ref = ?', $ref)
                ->where('name_ua IN (?) OR name_ru IN (?)', $variants)
                ->where('warehouse_count > 0')
                ->limit(1)
        ) !== false;
    }

    /**
     * Ref of the city with this name in either language; the biggest one when the name repeats.
     *
     * Repeated names are stored with the region in brackets, e.g. "Name (Region)", and match too.
     *
     * @param string $name
     * @return string|null
     */
    public function findRefByName(string $name): ?string
    {
        $variants = QueryNormalizer::variants($name);
        if ($variants === []) {
            return null;
        }

        $connection = $this->resource->getConnection();
        $conditions = [];
        foreach (['name_ua', 'name_ru'] as $column) {
            $conditions[] = $connection->quoteInto($column . ' IN (?)', $variants);
            foreach ($variants as $variant) {
                $conditions[] = $connection->quoteInto(
                    $column . ' LIKE ?',
                    QueryNormalizer::escapeLike($variant) . ' (%'
                );
            }
        }
        $ref = $connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(DirectoryWriter::CITY_TABLE), ['ref'])
                ->where(implode(' OR ', $conditions))
                ->where('warehouse_count > 0')
                ->order('warehouse_count DESC')
                ->limit(1)
        );

        return $ref === false ? null : (string)$ref;
    }

    /**
     * All cities with at least one selectable point.
     *
     * @param bool $townsOnly skip villages and other settlement types
     * @return list<array{ref: string, name: string, area: ?string}> Ukrainian names, sorted
     */
    public function getSelectableCities(bool $townsOnly = false): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(
                $this->resource->getTableName(DirectoryWriter::CITY_TABLE),
                ['ref', 'name' => 'name_ua', 'area' => 'area_ua']
            )
            ->where('warehouse_count > 0')
            ->order(['name_ua ASC', 'area_ua ASC']);
        if ($townsOnly) {
            $select->where('type_ua = ?', self::TYPE_TOWN);
        }
        $rows = $connection->fetchAll($select);

        return array_map(static fn (array $row): array => [
            'ref' => (string)$row['ref'],
            'name' => (string)$row['name'],
            'area' => $row['area'] === null || $row['area'] === '' ? null : (string)$row['area'],
        ], $rows);
    }
}
