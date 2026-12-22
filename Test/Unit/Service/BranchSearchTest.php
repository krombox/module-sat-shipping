<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Service;

use Krombox\SatShipping\Api\BranchRepositoryInterface;
use Krombox\SatShipping\Api\Data\BranchInterface;
use Krombox\SatShipping\Service\BranchSearch;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class BranchSearchTest extends TestCase
{
    private BranchRepositoryInterface&MockObject $branchRepository;
    private SearchCriteriaBuilder&MockObject $searchCriteriaBuilder;
    private SortOrderBuilder&MockObject $sortOrderBuilder;
    private BranchSearch $branchSearch;

    protected function setUp(): void
    {
        $this->branchRepository = $this->createMock(BranchRepositoryInterface::class);
        $this->searchCriteriaBuilder = $this->createMock(SearchCriteriaBuilder::class);
        $this->sortOrderBuilder = $this->createMock(SortOrderBuilder::class);

        $this->searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $this->searchCriteriaBuilder->method('addSortOrder')->willReturnSelf();
        $this->searchCriteriaBuilder->method('create')->willReturn($this->createMock(SearchCriteria::class));

        $this->sortOrderBuilder->method('setField')->willReturnSelf();
        $this->sortOrderBuilder->method('setDirection')->willReturnSelf();
        $this->sortOrderBuilder->method('create')->willReturn($this->createMock(SortOrder::class));

        $this->branchSearch = new BranchSearch(
            $this->branchRepository,
            $this->searchCriteriaBuilder,
            $this->sortOrderBuilder
        );
    }

    public function testGetByCityRefReturnsEmptyForBlankRef(): void
    {
        $this->branchRepository->expects($this->never())->method('getList');

        $this->assertSame([], $this->branchSearch->getByCityRef('   '));
    }

    public function testGetByCityRefReturnsReindexedActiveBranches(): void
    {
        $branch = $this->createMock(BranchInterface::class);
        $results = $this->createMock(SearchResultsInterface::class);
        $results->method('getItems')->willReturn([15 => $branch]);

        $this->searchCriteriaBuilder->expects($this->exactly(2))
            ->method('addFilter')
            ->willReturnSelf();

        $this->branchRepository->expects($this->once())
            ->method('getList')
            ->willReturn($results);

        $this->assertSame([$branch], $this->branchSearch->getByCityRef('city-lviv'));
    }
}
