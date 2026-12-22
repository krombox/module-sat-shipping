<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model;

use Krombox\SatShipping\Api\BranchRepositoryInterface;
use Krombox\SatShipping\Api\Data\BranchInterface;
use Krombox\SatShipping\Model\ResourceModel\Branch as BranchResource;
use Krombox\SatShipping\Model\ResourceModel\Branch\CollectionFactory;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Api\SearchResultsInterfaceFactory;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

class BranchRepository implements BranchRepositoryInterface
{
    /**
     * @param BranchResource $resource
     * @param BranchFactory $branchFactory
     * @param CollectionFactory $collectionFactory
     * @param CollectionProcessorInterface $collectionProcessor
     * @param SearchResultsInterfaceFactory $searchResultsFactory
     */
    public function __construct(
        private readonly BranchResource $resource,
        private readonly BranchFactory $branchFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly CollectionProcessorInterface $collectionProcessor,
        private readonly SearchResultsInterfaceFactory $searchResultsFactory
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getByRef(string $ref): BranchInterface
    {
        $branch = $this->branchFactory->create();
        $this->resource->load($branch, $ref, BranchInterface::REF);

        if ($branch->getId() === null) {
            throw new NoSuchEntityException(__('SAT branch with ref "%1" does not exist.', $ref));
        }

        return $branch;
    }

    /**
     * @inheritdoc
     */
    public function getList(SearchCriteriaInterface $searchCriteria): SearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);
        $searchResults->setItems($collection->getItems());
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }

    /**
     * @inheritdoc
     */
    public function save(BranchInterface $branch): BranchInterface
    {
        try {
            $this->resource->save($branch);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not save SAT branch: %1', $e->getMessage()), $e);
        }

        return $branch;
    }
}
