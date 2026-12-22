<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api;

use Krombox\SatShipping\Api\Data\CityOptionInterface;

interface CitySearchInterface
{
    /**
     * @param string $query
     * @param int $limit
     * @return \Krombox\SatShipping\Api\Data\CityOptionInterface[]
     */
    public function search(string $query = '', int $limit = 50): array;

    /**
     * @param string $cityName
     * @param string|null $region
     * @return \Krombox\SatShipping\Api\Data\CityOptionInterface|null
     */
    public function resolve(string $cityName, ?string $region = null): ?CityOptionInterface;
}
