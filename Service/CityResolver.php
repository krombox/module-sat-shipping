<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Service;

use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Model\ResourceModel\City as CityResource;

class CityResolver
{
    /**
     * @var array<string, array{hasBranch: bool, hasDoorDelivery: bool}>
     */
    private array $availabilityCache = [];

    /**
     * @param CityResource $cityResource
     */
    public function __construct(
        private readonly CityResource $cityResource
    ) {
    }

    /**
     * @param string $cityName
     * @param string|null $region
     * @return string|null
     */
    public function resolve(string $cityName, ?string $region = null): ?string
    {
        $normalized = $this->normalizeCity($cityName);
        if ($normalized === '') {
            return null;
        }

        $rows = $this->cityResource->findActiveByDescription($normalized);
        if ($rows === []) {
            return null;
        }

        if (count($rows) === 1) {
            return (string)$rows[0][CityInterface::REF];
        }

        $normalizedRegion = $this->normalizeRegion((string)$region);
        if ($normalizedRegion !== '') {
            $regionMatches = array_values(array_filter(
                $rows,
                static fn (array $row): bool => str_starts_with(
                    mb_strtolower(trim((string)($row[CityInterface::REGION] ?? ''))),
                    $normalizedRegion
                )
            ));

            if (count($regionMatches) === 1) {
                return (string)$regionMatches[0][CityInterface::REF];
            }

            if ($regionMatches !== []) {
                $rows = $regionMatches;
            }
        }

        $branchMatches = array_values(array_filter(
            $rows,
            static fn (array $row): bool => (bool)($row[CityInterface::HAS_BRANCH] ?? false)
        ));

        if (count($branchMatches) === 1) {
            return (string)$branchMatches[0][CityInterface::REF];
        }

        return null;
    }

    /**
     * @param string $cityRef
     * @return bool
     */
    public function hasBranch(string $cityRef): bool
    {
        return $this->getAvailability($cityRef)['hasBranch'];
    }

    /**
     * @param string $cityRef
     * @return bool
     */
    public function hasDoorDelivery(string $cityRef): bool
    {
        return $this->getAvailability($cityRef)['hasDoorDelivery'];
    }

    /**
     * @param string $cityRef
     * @return array{hasBranch: bool, hasDoorDelivery: bool}
     */
    private function getAvailability(string $cityRef): array
    {
        if (isset($this->availabilityCache[$cityRef])) {
            return $this->availabilityCache[$cityRef];
        }

        $row = $this->cityResource->getServiceAvailability($cityRef);
        $availability = [
            'hasBranch' => $row !== null && (bool)($row[CityInterface::HAS_BRANCH] ?? false),
            'hasDoorDelivery' => $row !== null && (bool)($row[CityInterface::HAS_DOOR_DELIVERY] ?? false),
        ];

        $this->availabilityCache[$cityRef] = $availability;

        return $availability;
    }

    /**
     * Strip parenthetical suffixes and common settlement prefixes from a city name.
     *
     * @param string $cityName
     * @return string
     */
    private function normalizeCity(string $cityName): string
    {
        $name = trim($cityName);
        $name = (string)preg_replace('/\s*\([^()]*\)\s*$/u', '', $name);
        $name = (string)preg_replace('/^(м|г|с|смт)\.?\s+/iu', '', $name);

        return trim($name);
    }

    /**
     * Normalize a region name to a lowercase stem for prefix matching.
     *
     * @param string $region
     * @return string
     */
    private function normalizeRegion(string $region): string
    {
        $normalized = trim($region);
        $normalized = (string)preg_replace('/\s+(область|обл\.?)$/iu', '', $normalized);
        $normalized = trim($normalized);

        return $normalized !== '' ? mb_strtolower($normalized) : '';
    }
}
