<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Resolver;

use Magento\Directory\Model\Region;
use Magento\Directory\Model\RegionFactory;

class RegionResolver
{
    private const UA_REGION_ISO_MAP = [
        'вінницька область' => 'UA-05',
        'волинська область' => 'UA-07',
        'луганська область' => 'UA-09',
        'дніпропетровська область' => 'UA-12',
        'донецька область' => 'UA-14',
        'житомирська область' => 'UA-18',
        'закарпатська область' => 'UA-21',
        'запорізька область' => 'UA-23',
        'івано-франківська область' => 'UA-26',
        'київ' => 'UA-30',
        'київська область' => 'UA-32',
        'кіровоградська область' => 'UA-35',
        'севастополь' => 'UA-40',
        'автономна республіка крим' => 'UA-43',
        'львівська область' => 'UA-46',
        'миколаївська область' => 'UA-48',
        'одеська область' => 'UA-51',
        'полтавська область' => 'UA-53',
        'рівненська область' => 'UA-56',
        'сумська область' => 'UA-59',
        'тернопільська область' => 'UA-61',
        'харківська область' => 'UA-63',
        'херсонська область' => 'UA-65',
        'хмельницька область' => 'UA-68',
        'черкаська область' => 'UA-71',
        'чернігівська область' => 'UA-74',
        'прилуцький р-н' => 'UA-74',
        'чернівецька область' => 'UA-77',
    ];

    /**
     * @param RegionFactory $regionFactory
     */
    public function __construct(
        private readonly RegionFactory $regionFactory
    ) {
    }

    /**
     * @param string $regionName
     * @param string $countryId
     * @return Region|null
     */
    public function resolve(string $regionName, string $countryId = 'UA'): ?Region
    {
        if ($countryId !== 'UA') {
            return null;
        }

        $normalized = mb_strtolower(trim($regionName));
        if ($normalized === '' || !isset(self::UA_REGION_ISO_MAP[$normalized])) {
            return null;
        }

        $region = $this->regionFactory->create()->loadByCode(self::UA_REGION_ISO_MAP[$normalized], $countryId);

        return $region->getId() ? $region : null;
    }
}
