<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Service;

use Krombox\SatShipping\Api\CityRepositoryInterface;
use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Service\CityResolver;
use Krombox\SatShipping\Service\CitySearch;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SearchResultsInterface;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\DB\Helper as ResourceHelper;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CitySearchTest extends TestCase
{
    private CityRepositoryInterface&MockObject $cityRepository;
    private SearchCriteriaBuilder&MockObject $searchCriteriaBuilder;
    private SortOrderBuilder&MockObject $sortOrderBuilder;
    private CityResolver&MockObject $cityResolver;
    private ResourceHelper&MockObject $resourceHelper;
    private CitySearch $citySearch;

    protected function setUp(): void
    {
        $this->cityRepository = $this->createMock(CityRepositoryInterface::class);
        $this->searchCriteriaBuilder = $this->createMock(SearchCriteriaBuilder::class);
        $this->sortOrderBuilder = $this->createMock(SortOrderBuilder::class);
        $this->cityResolver = $this->createMock(CityResolver::class);
        $this->resourceHelper = $this->createMock(ResourceHelper::class);

        $this->searchCriteriaBuilder->method('addFilter')->willReturnSelf();
        $this->searchCriteriaBuilder->method('addSortOrder')->willReturnSelf();
        $this->searchCriteriaBuilder->method('setPageSize')->willReturnSelf();
        $this->searchCriteriaBuilder->method('setCurrentPage')->willReturnSelf();
        $this->searchCriteriaBuilder->method('create')->willReturn($this->createMock(SearchCriteria::class));

        $this->sortOrderBuilder->method('setField')->willReturnSelf();
        $this->sortOrderBuilder->method('setDirection')->willReturnSelf();
        $this->sortOrderBuilder->method('create')->willReturn($this->createMock(SortOrder::class));

        $this->citySearch = new CitySearch(
            $this->cityRepository,
            $this->searchCriteriaBuilder,
            $this->sortOrderBuilder,
            $this->cityResolver,
            $this->resourceHelper
        );
    }

    public function testSearchReturnsReindexedActiveCities(): void
    {
        $city = $this->createMock(CityInterface::class);
        $results = $this->createMock(SearchResultsInterface::class);
        $results->method('getItems')->willReturn([14 => $city]);

        $this->searchCriteriaBuilder->expects($this->once())
            ->method('addFilter')
            ->with(CityInterface::IS_ACTIVE, 1)
            ->willReturnSelf();

        $this->cityRepository->expects($this->once())
            ->method('getList')
            ->willReturn($results);

        $this->assertSame([$city], $this->citySearch->search('', 50));
    }

    public function testSearchAppliesLikeFilterAndClampsLimit(): void
    {
        $results = $this->createMock(SearchResultsInterface::class);
        $results->method('getItems')->willReturn([]);

        $this->resourceHelper->expects($this->once())
            ->method('escapeLikeValue')
            ->with('Львів', ['position' => 'any'])
            ->willReturn('%Львів%');

        $this->searchCriteriaBuilder->expects($this->exactly(2))
            ->method('addFilter')
            ->willReturnSelf();
        $this->searchCriteriaBuilder->expects($this->once())
            ->method('setPageSize')
            ->with(100)
            ->willReturnSelf();

        $this->cityRepository->expects($this->once())
            ->method('getList')
            ->willReturn($results);

        $this->assertSame([], $this->citySearch->search('  Львів  ', 500));
    }

    public function testResolveReturnsMatchedCityOrNull(): void
    {
        $city = $this->createMock(CityInterface::class);

        $this->cityResolver->expects($this->exactly(2))
            ->method('resolve')
            ->willReturnMap([
                ['Полтавка', 'Сумська область', 'city-ref-sumy'],
                ['Unknown', null, null],
            ]);

        $this->cityRepository->expects($this->once())
            ->method('getByRef')
            ->with('city-ref-sumy')
            ->willReturn($city);

        $this->assertSame($city, $this->citySearch->resolve('Полтавка', 'Сумська область'));
        $this->assertNull($this->citySearch->resolve('Unknown'));
    }
}
