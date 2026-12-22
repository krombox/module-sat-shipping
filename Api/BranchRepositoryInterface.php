<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api;

use Krombox\SatShipping\Api\Data\BranchInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

interface BranchRepositoryInterface
{
    /**
     * @param string $ref
     * @return BranchInterface
     * @throws NoSuchEntityException
     */
    public function getByRef(string $ref): BranchInterface;

    /**
     * @param SearchCriteriaInterface $searchCriteria
     * @return SearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): SearchResultsInterface;

    /**
     * @param BranchInterface $branch
     * @return BranchInterface
     * @throws CouldNotSaveException
     */
    public function save(BranchInterface $branch): BranchInterface;
}
