<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Yu\NovaPoshta\Api\Data\ParcelInterface;
use Yu\NovaPoshta\Model\Rate\CurrencyConverter;
use Yu\NovaPoshtaApi\Enum\WarehouseCategory;
use Yu\NovaPoshtaApi\Model\Warehouse;

/**
 * Conditions for points a customer may pick, shared by the carrier, the point search and the checkout validation.
 */
class WarehouseSelect
{
    public function __construct(
        private readonly ResourceConnection $resource,
        private readonly CurrencyConverter $currencyConverter,
    ) {
    }

    /**
     * Limit the select to selectable points of the city and categories that fit the parcel.
     *
     * @param Select $select
     * @param string $cityRef
     * @param list<WarehouseCategory> $categories
     * @param ParcelInterface|null $parcel
     * @param string $alias
     * @return void
     */
    public function applySelectable(
        Select $select,
        string $cityRef,
        array $categories,
        ?ParcelInterface $parcel = null,
        string $alias = 'main_table'
    ): void {
        $column = static fn (string $name): string => $alias . '.' . $name;

        $select->where($column('city_ref') . ' = ?', $cityRef)
            ->where($column('status') . ' = ?', Warehouse::STATUS_WORKING)
            ->where($column('deny_to_select') . ' = 0');
        if ($categories === []) {
            $select->where('1 = 0');

            return;
        }
        $select->where(
            $column('category') . ' IN (?)',
            array_map(static fn (WarehouseCategory $category): string => $category->value, $categories)
        );
        if ($parcel === null) {
            return;
        }

        $maxWeight = sprintf('COALESCE(%s, %s)', $column('max_weight_total'), $column('max_weight_place'));
        $select->where(sprintf('%1$s IS NULL OR %1$s >= ?', $maxWeight), $parcel->getWeight());
        // the point limit is in UAH, the parcel value in the base currency
        $select->where(
            sprintf('%1$s IS NULL OR %1$s >= ?', $column('max_declared_cost')),
            $this->currencyConverter->toUah($parcel->getDeclaredCost()) ?? $parcel->getDeclaredCost()
        );

        $size = [$parcel->getWidth(), $parcel->getHeight(), $parcel->getLength()];
        if (in_array(null, $size, true)) {
            return;
        }
        // the box may be turned: compare sorted parcel sides with sorted point limits
        rsort($size);
        [$width, $height, $length] = [$column('max_width'), $column('max_height'), $column('max_length')];
        $largest = sprintf('GREATEST(%s, %s, %s)', $width, $height, $length);
        $smallest = sprintf('LEAST(%s, %s, %s)', $width, $height, $length);
        $select->where(sprintf(
            '%1$s IS NULL OR %2$s IS NULL OR %3$s IS NULL OR (%4$s >= %6$d AND %1$s + %2$s + %3$s - %4$s - %5$s >= %7$d'
            . ' AND %5$s >= %8$d)',
            $width,
            $height,
            $length,
            $largest,
            $smallest,
            $size[0],
            $size[1],
            $size[2]
        ));
    }

    /**
     * Whether the city has a selectable point of the categories that fits the parcel.
     *
     * @param string $cityRef
     * @param list<WarehouseCategory> $categories
     * @param ParcelInterface|null $parcel
     * @return bool
     */
    public function hasSelectable(string $cityRef, array $categories, ?ParcelInterface $parcel = null): bool
    {
        return $this->exists(null, $cityRef, $categories, $parcel);
    }

    /**
     * This point is in the city, of a fitting category, selectable, and the parcel fits it.
     *
     * @param string $warehouseRef
     * @param string $cityRef
     * @param list<WarehouseCategory> $categories
     * @param ParcelInterface|null $parcel
     * @return bool
     */
    public function isSelectable(
        string $warehouseRef,
        string $cityRef,
        array $categories,
        ?ParcelInterface $parcel = null
    ): bool {
        return $this->exists($warehouseRef, $cityRef, $categories, $parcel);
    }

    /**
     * Whether a fitting point exists; with a Ref, whether that point fits.
     *
     * @param string|null $warehouseRef
     * @param string $cityRef
     * @param list<WarehouseCategory> $categories
     * @param ParcelInterface|null $parcel
     * @return bool
     */
    private function exists(?string $warehouseRef, string $cityRef, array $categories, ?ParcelInterface $parcel): bool
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['main_table' => $this->resource->getTableName(DirectoryWriter::WAREHOUSE_TABLE)], ['warehouse_id'])
            ->limit(1);
        if ($warehouseRef !== null) {
            $select->where('main_table.ref = ?', $warehouseRef);
        }
        $this->applySelectable($select, $cityRef, $categories, $parcel);

        return $connection->fetchOne($select) !== false;
    }
}
