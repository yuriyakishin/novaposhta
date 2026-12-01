<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model;

use Magento\Framework\Model\AbstractModel;
use Yu\NovaPoshta\Api\Data\CityInterface;
use Yu\NovaPoshta\Model\ResourceModel\City as CityResource;

class City extends AbstractModel implements CityInterface
{
    // set by the repository: Config::LANGUAGE_UA or Config::LANGUAGE_RU
    public const NAME_LANGUAGE = 'name_language';

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(CityResource::class);
    }

    /**
     * @inheritdoc
     */
    public function getId(): ?int
    {
        $id = $this->getData('city_id');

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
    public function getName(): string
    {
        return (string)$this->localized('name');
    }

    /**
     * @inheritdoc
     */
    public function getNameUa(): string
    {
        return (string)$this->getData('name_ua');
    }

    /**
     * @inheritdoc
     */
    public function getNameRu(): ?string
    {
        return $this->stringOrNull('name_ru');
    }

    /**
     * @inheritdoc
     */
    public function getType(): ?string
    {
        return $this->localized('type');
    }

    /**
     * @inheritdoc
     */
    public function getAreaRef(): ?string
    {
        return $this->stringOrNull('area_ref');
    }

    /**
     * @inheritdoc
     */
    public function getArea(): ?string
    {
        return $this->localized('area');
    }

    /**
     * @inheritdoc
     */
    public function getWarehouseCount(): int
    {
        return (int)$this->getData('warehouse_count');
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
}
