<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Setup\Patch\Data;

use Magento\Directory\Setup\Patch\Data\AddDataForUkraine;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class AddUkrainianRegionNames implements DataPatchInterface
{
    private const LOCALE = 'uk_UA';
    private const COUNTRY_ID = 'UA';

    private const REGION_NAMES = [
        'UA-05' => 'Вінницька область',
        'UA-07' => 'Волинська область',
        'UA-09' => 'Луганська область',
        'UA-12' => 'Дніпропетровська область',
        'UA-14' => 'Донецька область',
        'UA-18' => 'Житомирська область',
        'UA-21' => 'Закарпатська область',
        'UA-23' => 'Запорізька область',
        'UA-26' => 'Івано-Франківська область',
        'UA-30' => 'Київ',
        'UA-32' => 'Київська область',
        'UA-35' => 'Кіровоградська область',
        'UA-40' => 'Севастополь',
        'UA-43' => 'Автономна Республіка Крим',
        'UA-46' => 'Львівська область',
        'UA-48' => 'Миколаївська область',
        'UA-51' => 'Одеська область',
        'UA-53' => 'Полтавська область',
        'UA-56' => 'Рівненська область',
        'UA-59' => 'Сумська область',
        'UA-61' => 'Тернопільська область',
        'UA-63' => 'Харківська область',
        'UA-65' => 'Херсонська область',
        'UA-68' => 'Хмельницька область',
        'UA-71' => 'Черкаська область',
        'UA-74' => 'Чернігівська область',
        'UA-77' => 'Чернівецька область',
    ];

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup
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
                ->where('country_id = ?', self::COUNTRY_ID)
                ->where('code IN (?)', array_keys(self::REGION_NAMES))
        );

        $rows = [];
        foreach ($regionIds as $code => $regionId) {
            $rows[] = [self::LOCALE, (int)$regionId, self::REGION_NAMES[$code]];
        }

        if ($rows !== []) {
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
