<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model;

use Krombox\SatShipping\Api\CityRepositoryInterface;
use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Model\ResourceModel\City as CityResource;
use Krombox\SatShipping\Model\ResourceModel\City\CollectionFactory;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Api\SearchResultsInterfaceFactory;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

class CityRepository implements CityRepositoryInterface
{
    /**
     * @param CityResource $resource
     * @param CityFactory $cityFactory
     * @param CollectionFactory $collectionFactory
     * @param CollectionProcessorInterface $collectionProcessor
     * @param SearchResultsInterfaceFactory $searchResultsFactory
     */
    public function __construct(
        private readonly CityResource $resource,
        private readonly CityFactory $cityFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly CollectionProcessorInterface $collectionProcessor,
        private readonly SearchResultsInterfaceFactory $searchResultsFactory
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getByRef(string $ref): CityInterface
    {
        $city = $this->cityFactory->create();
        $this->resource->load($city, $ref, CityInterface::REF);

        if ($city->getId() === null) {
            throw new NoSuchEntityException(__('SAT city with ref "%1" does not exist.', $ref));
        }

        return $city;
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
    public function save(CityInterface $city): CityInterface
    {
        try {
            $this->resource->save($city);
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not save SAT city: %1', $e->getMessage()), $e);
        }

        return $city;
    }
}
