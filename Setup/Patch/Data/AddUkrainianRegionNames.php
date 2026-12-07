<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Setup\Patch\Data;

use Magento\Directory\Setup\Patch\Data\AddDataForUkraine;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Ukrainian names of Ukraine's regions for the uk_UA locale: Magento ships them in English only,
 * and region names come from the database, not from translation files.
 */
class AddUkrainianRegionNames implements DataPatchInterface
{
    private const LOCALE = 'uk_UA';

    /**
     * ISO 3166-2 code => Ukrainian name.
     */
    private const NAMES = [
        'UA-71' => 'Черкаська область',
        'UA-74' => 'Чернігівська область',
        'UA-77' => 'Чернівецька область',
        'UA-12' => 'Дніпропетровська область',
        'UA-14' => 'Донецька область',
        'UA-26' => 'Івано-Франківська область',
        'UA-63' => 'Харківська область',
        'UA-65' => 'Херсонська область',
        'UA-68' => 'Хмельницька область',
        'UA-35' => 'Кіровоградська область',
        'UA-32' => 'Київська область',
        'UA-09' => 'Луганська область',
        'UA-46' => 'Львівська область',
        'UA-48' => 'Миколаївська область',
        'UA-51' => 'Одеська область',
        'UA-53' => 'Полтавська область',
        'UA-56' => 'Рівненська область',
        'UA-59' => 'Сумська область',
        'UA-61' => 'Тернопільська область',
        'UA-05' => 'Вінницька область',
        'UA-07' => 'Волинська область',
        'UA-21' => 'Закарпатська область',
        'UA-23' => 'Запорізька область',
        'UA-18' => 'Житомирська область',
        'UA-43' => 'Автономна Республіка Крим',
        'UA-30' => 'Київ',
        'UA-40' => 'Севастополь',
    ];

    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
    ) {
    }

    /**
     * @inheritdoc
     */
    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $regionIds = $connection->fetchPairs(
            $connection->select()
                ->from($this->moduleDataSetup->getTable('directory_country_region'), ['code', 'region_id'])
                ->where('country_id = ?', 'UA')
                ->where('code IN (?)', array_keys(self::NAMES))
        );

        $rows = [];
        foreach ($regionIds as $code => $regionId) {
            $rows[] = [self::LOCALE, (int)$regionId, self::NAMES[$code]];
        }
        if ($rows !== []) {
            // a name the store has already set for uk_UA is kept
            $connection->insertArray(
                $this->moduleDataSetup->getTable('directory_country_region_name'),
                ['locale', 'region_id', 'name'],
                $rows,
                AdapterInterface::INSERT_IGNORE
            );
        }

        return $this;
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies(): array
    {
        return [AddDataForUkraine::class];
    }

    /**
     * @inheritdoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
