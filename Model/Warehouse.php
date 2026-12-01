<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model;

use Magento\Framework\Model\AbstractModel;
use Yu\NovaPoshta\Api\Data\WarehouseInterface;
use Yu\NovaPoshta\Model\ResourceModel\Warehouse as WarehouseResource;
use Yu\NovaPoshtaApi\Model\Warehouse as ApiWarehouse;

class Warehouse extends AbstractModel implements WarehouseInterface
{
    // set by the repository: Config::LANGUAGE_UA or Config::LANGUAGE_RU
    public const NAME_LANGUAGE = 'name_language';

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(WarehouseResource::class);
    }

    /**
     * @inheritdoc
     */
    public function getId(): ?int
    {
        $id = $this->getData('warehouse_id');

        return $id === null ? null : (int)$id;
    }

    /**
     * @inheritdoc
     */
    public function getRef(): string
    {
        return (string)$this->getData('ref');
    }

    /**
     * @inheritdoc
     */
    public function getCityRef(): string
    {
        return (string)$this->getData('city_ref');
    }

    /**
     * @inheritdoc
     */
    public function getNumber(): ?int
    {
        return $this->intOrNull('number');
    }

    /**
     * @inheritdoc
     */
    public function getCategory(): string
    {
        return (string)$this->getData('category');
    }

    /**
     * @inheritdoc
     */
    public function getPostMachineType(): ?string
    {
        return $this->stringOrNull('post_machine_type');
    }

    /**
     * @inheritdoc
     */
    public function getName(): string
    {
        return (string)$this->localized('name');
    }

    /**
     * @inheritdoc
     */
    public function getAddress(): ?string
    {
        return $this->localized('address');
    }

    /**
     * @inheritdoc
     */
    public function getPostcode(): ?string
    {
        return $this->stringOrNull('postcode');
    }

    /**
     * @inheritdoc
     */
    public function getMaxWeight(): ?float
    {
        return $this->floatOrNull('max_weight_total') ?? $this->floatOrNull('max_weight_place');
    }

    /**
     * @inheritdoc
     */
    public function getMaxWidth(): ?int
    {
        return $this->intOrNull('max_width');
    }

    /**
     * @inheritdoc
     */
    public function getMaxHeight(): ?int
    {
        return $this->intOrNull('max_height');
    }

    /**
     * @inheritdoc
     */
    public function getMaxLength(): ?int
    {
        return $this->intOrNull('max_length');
    }

    /**
     * @inheritdoc
     */
    public function getMaxDeclaredCost(): ?float
    {
        return $this->floatOrNull('max_declared_cost');
    }

    /**
     * @inheritdoc
     */
    public function hasPaymentAccess(): bool
    {
        return (bool)$this->getData('payment_access');
    }

    /**
     * @inheritdoc
     */
    public function getSchedule(): ?string
    {
        return $this->stringOrNull('schedule');
    }

    /**
     * @inheritdoc
     */
    public function getLatitude(): ?float
    {
        return $this->floatOrNull('latitude');
    }

    /**
     * @inheritdoc
     */
    public function getLongitude(): ?float
    {
        return $this->floatOrNull('longitude');
    }

    /**
     * @inheritdoc
     */
    public function isSelectable(): bool
    {
        return $this->getData('status') === ApiWarehouse::STATUS_WORKING && !(bool)$this->getData('deny_to_select');
    }

    /**
     * @inheritdoc
     */
    public function isForResidentsOnly(): bool
    {
        return $this->getData('post_machine_type') === ApiWarehouse::POST_MACHINE_FOR_RESIDENTS;
    }

    /**
     * @inheritdoc
     */
    public function getUpdatedAt(): ?string
    {
        return $this->stringOrNull('updated_at');
    }

    /**
     * Name in the store language; Ukrainian when the Russian one is empty.
     *
     * @param string $field
     * @return string|null
     */
    private function localized(string $field): ?string
    {
        if ($this->getData(self::NAME_LANGUAGE) === Config::LANGUAGE_RU) {
            $value = $this->stringOrNull($field . '_ru');
            if ($value !== null) {
                return $value;
            }
        }

        return $this->stringOrNull($field . '_ua');
    }

    /**
     * Read a column as string; empty means null.
     *
     * @param string $key
     * @return string|null
     */
    private function stringOrNull(string $key): ?string
    {
        $value = $this->getData($key);

        return $value === null || $value === '' ? null : (string)$value;
    }

    /**
     * Read a column as int; non-numeric means null.
     *
     * @param string $key
     * @return int|null
     */
    private function intOrNull(string $key): ?int
    {
        $value = $this->getData($key);

        return is_numeric($value) ? (int)$value : null;
    }

    // zero limits are stored as NULL by the import, so a stored 0 never means "no limit"
    /**
     * Read a positive column value as float; zero or empty means "no limit".
     *
     * @param string $key
     * @return float|null
     */
    private function floatOrNull(string $key): ?float
    {
        $value = $this->getData($key);

        return is_numeric($value) && (float)$value > 0 ? (float)$value : null;
    }
}
