<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Service;

use Krombox\SatShipping\Api\CityRepositoryInterface;
use Krombox\SatShipping\Api\CitySearchInterface;
use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Api\Data\CityOptionInterface;
use Krombox\SatShipping\Service\CityOptionsProvider;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Reflection\DataObjectProcessor;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CityOptionsProviderTest extends TestCase
{
    private CitySearchInterface&MockObject $citySearch;
    private CityRepositoryInterface&MockObject $cityRepository;
    private DataObjectProcessor&MockObject $dataObjectProcessor;
    private CityOptionsProvider $provider;

    protected function setUp(): void
    {
        $this->citySearch = $this->createMock(CitySearchInterface::class);
        $this->cityRepository = $this->createMock(CityRepositoryInterface::class);
        $this->dataObjectProcessor = $this->createMock(DataObjectProcessor::class);

        $this->provider = new CityOptionsProvider(
            $this->citySearch,
            $this->cityRepository,
            $this->dataObjectProcessor
        );
    }

    public function testGetInitialCitiesSerializesActiveCityOptions(): void
    {
        $lviv = $this->createMock(CityOptionInterface::class);
        $expected = [
            'ref' => 'city-lviv',
            'description' => 'Львів',
            'region' => 'ЛЬВІВСЬКА ОБЛАСТЬ',
            'district' => 'місто',
            'has_branch' => true,
            'has_door_delivery' => true,
        ];

        $this->citySearch->expects($this->once())
            ->method('search')
            ->with('', CityOptionsProvider::DEFAULT_LIMIT)
            ->willReturn([$lviv]);

        $this->dataObjectProcessor->expects($this->once())
            ->method('buildOutputDataArray')
            ->with($lviv, CityOptionInterface::class)
            ->willReturn($expected);

        $this->assertSame([$expected], $this->provider->getInitialCities());
    }

    public function testGetInitialCitiesPrependsSelectedActiveCityWhenOutsideChunk(): void
    {
        $lviv = $this->createMock(CityOptionInterface::class);
        $lviv->method('getRef')->willReturn('city-lviv');

        $selected = $this->createMock(CityInterface::class);
        $selected->method('getRef')->willReturn('city-selected');
        $selected->method('getIsActive')->willReturn(true);

        $this->citySearch->method('search')->willReturn([$lviv]);
        $this->cityRepository->expects($this->once())
            ->method('getByRef')
            ->with('city-selected')
            ->willReturn($selected);

        $this->dataObjectProcessor->expects($this->exactly(2))
            ->method('buildOutputDataArray')
            ->willReturnCallback(
                static fn (CityOptionInterface $city): array => ['ref' => $city->getRef()]
            );

        $result = $this->provider->getInitialCities('city-selected');

        $this->assertSame([['ref' => 'city-selected'], ['ref' => 'city-lviv']], $result);
    }

    public function testGetInitialCitiesIgnoresMissingSelectedCity(): void
    {
        $this->citySearch->method('search')->willReturn([]);
        $this->cityRepository->expects($this->once())
            ->method('getByRef')
            ->with('missing-ref')
            ->willThrowException(new NoSuchEntityException(__('Not found')));

        $this->dataObjectProcessor->expects($this->never())->method('buildOutputDataArray');

        $this->assertSame([], $this->provider->getInitialCities('missing-ref'));
    }
}
