<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Service;

use Krombox\SatShipping\Api\CityRepositoryInterface;
use Krombox\SatShipping\Api\CitySearchInterface;
use Krombox\SatShipping\Api\Data\CityOptionInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Reflection\DataObjectProcessor;

class CityOptionsProvider
{
    public const DEFAULT_LIMIT = 50;

    /**
     * @param CitySearchInterface $citySearch
     * @param CityRepositoryInterface $cityRepository
     * @param DataObjectProcessor $dataObjectProcessor
     */
    public function __construct(
        private readonly CitySearchInterface $citySearch,
        private readonly CityRepositoryInterface $cityRepository,
        private readonly DataObjectProcessor $dataObjectProcessor
    ) {
    }

    /**
     * @param string|null $selectedCityRef
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public function getInitialCities(?string $selectedCityRef = null, int $limit = self::DEFAULT_LIMIT): array
    {
        $cities = $this->citySearch->search('', $limit);
        $cities = $this->prependSelectedCityIfMissing($cities, $selectedCityRef);

        $result = [];
        foreach ($cities as $city) {
            $result[] = $this->dataObjectProcessor->buildOutputDataArray($city, CityOptionInterface::class);
        }

        return $result;
    }

    /**
     * @param CityOptionInterface[] $cities
     * @param string|null $selectedCityRef
     * @return CityOptionInterface[]
     */
    private function prependSelectedCityIfMissing(array $cities, ?string $selectedCityRef): array
    {
        $selectedCityRef = trim((string)$selectedCityRef);
        if ($selectedCityRef === '') {
            return $cities;
        }

        foreach ($cities as $city) {
            if ($city->getRef() === $selectedCityRef) {
                return $cities;
            }
        }

        try {
            $selectedCity = $this->cityRepository->getByRef($selectedCityRef);
            if ($selectedCity->getIsActive()) {
                array_unshift($cities, $selectedCity);
            }
        } catch (NoSuchEntityException) {
            return $cities;
        }

        return $cities;
    }
}
