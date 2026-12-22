<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Service;

use Krombox\SatShipping\Api\BranchRepositoryInterface;
use Krombox\SatShipping\Api\BranchSearchInterface;
use Krombox\SatShipping\Api\Data\BranchInterface;
use Krombox\SatShipping\Api\Data\BranchOptionInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;

class BranchSearch implements BranchSearchInterface
{
    private const MAX_CITY_REF_LENGTH = 64;

    /**
     * @param BranchRepositoryInterface $branchRepository
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @param SortOrderBuilder $sortOrderBuilder
     */
    public function __construct(
        private readonly BranchRepositoryInterface $branchRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly SortOrderBuilder $sortOrderBuilder
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getByCityRef(string $cityRef): array
    {
        $cityRef = trim($cityRef);
        if ($cityRef === '' || strlen($cityRef) > self::MAX_CITY_REF_LENGTH) {
            return [];
        }

        $searchCriteria = $this->createSearchCriteria($cityRef);

        /** @var BranchOptionInterface[] $items */
        $items = array_values($this->branchRepository->getList($searchCriteria)->getItems());

        return $items;
    }

    /**
     * @param string $cityRef
     * @return SearchCriteriaInterface
     */
    private function createSearchCriteria(string $cityRef): SearchCriteriaInterface
    {
        return $this->searchCriteriaBuilder
            ->addFilter(BranchInterface::CITY_REF, $cityRef)
            ->addFilter(BranchInterface::IS_ACTIVE, 1)
            ->addSortOrder($this->buildSortOrder(BranchInterface::NUMBER, SortOrder::SORT_ASC))
            ->addSortOrder($this->buildSortOrder(BranchInterface::DESCRIPTION, SortOrder::SORT_ASC))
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
