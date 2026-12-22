<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api;

use Krombox\SatShipping\Api\Data\CityInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

interface CityRepositoryInterface
{
    /**
     * @param string $ref
     * @return CityInterface
     * @throws NoSuchEntityException
     */
    public function getByRef(string $ref): CityInterface;

    /**
     * @param SearchCriteriaInterface $searchCriteria
     * @return SearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): SearchResultsInterface;

    /**
     * @param CityInterface $city
     * @return CityInterface
     * @throws CouldNotSaveException
     */
    public function save(CityInterface $city): CityInterface;
}
