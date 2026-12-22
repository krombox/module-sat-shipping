<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Service;

use Krombox\SatShipping\Api\CityRepositoryInterface;
use Krombox\SatShipping\Api\CitySearchInterface;
use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Api\Data\CityOptionInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\DB\Helper as ResourceHelper;
use Magento\Framework\Exception\NoSuchEntityException;

class CitySearch implements CitySearchInterface
{
    private const MAX_LIMIT = 100;
    private const MAX_QUERY_LENGTH = 128;
    private const CONDITION_LIKE = 'like';

    /**
     * @param CityRepositoryInterface $cityRepository
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @param SortOrderBuilder $sortOrderBuilder
     * @param CityResolver $cityResolver
     * @param ResourceHelper $resourceHelper
     */
    public function __construct(
        private readonly CityRepositoryInterface $cityRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly SortOrderBuilder $sortOrderBuilder,
        private readonly CityResolver $cityResolver,
        private readonly ResourceHelper $resourceHelper
    ) {
    }

    /**
     * @inheritdoc
     */
    public function search(string $query = '', int $limit = 50): array
    {
        if (mb_strlen(trim($query)) > self::MAX_QUERY_LENGTH) {
            return [];
        }

        $searchCriteria = $this->createSearchCriteria($query, $limit);

        /** @var CityOptionInterface[] $items */
        $items = array_values($this->cityRepository->getList($searchCriteria)->getItems());

        return $items;
    }

    /**
     * @inheritdoc
     */
    public function resolve(string $cityName, ?string $region = null): ?CityOptionInterface
    {
        if (
            mb_strlen(trim($cityName)) > self::MAX_QUERY_LENGTH
            || ($region !== null && mb_strlen(trim($region)) > self::MAX_QUERY_LENGTH)
        ) {
            return null;
        }

        $cityRef = $this->cityResolver->resolve($cityName, $region);
        if ($cityRef === null) {
            return null;
        }

        try {
            return $this->cityRepository->getByRef($cityRef);
        } catch (NoSuchEntityException) {
            return null;
        }
    }

    /**
     * @param string $query
     * @param int $limit
     * @return SearchCriteriaInterface
     */
    private function createSearchCriteria(string $query, int $limit): SearchCriteriaInterface
    {
        $limit = max(1, min($limit, self::MAX_LIMIT));
        $query = trim($query);

        $this->searchCriteriaBuilder->addFilter(CityInterface::IS_ACTIVE, 1);

        if ($query !== '') {
            $escapedQuery = $this->resourceHelper->escapeLikeValue($query, ['position' => 'any']);
            $this->searchCriteriaBuilder->addFilter(CityInterface::DESCRIPTION, $escapedQuery, self::CONDITION_LIKE);
        }

        return $this->searchCriteriaBuilder
            ->addSortOrder($this->buildSortOrder(CityInterface::HAS_BRANCH, SortOrder::SORT_DESC))
            ->addSortOrder($this->buildSortOrder(CityInterface::DESCRIPTION, SortOrder::SORT_ASC))
            ->setPageSize($limit)
            ->setCurrentPage(1)
            ->create();
    }

    /**
     * @param string $field
     * @param string $direction
     * @return SortOrder
     */
    private function buildSortOrder(string $field, string $direction): SortOrder
    {
        return $this->sortOrderBuilder
            ->setField($field)
            ->setDirection($direction)
            ->create();
    }
}
