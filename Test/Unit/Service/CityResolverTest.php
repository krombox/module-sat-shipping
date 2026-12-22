<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Service;

use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Model\ResourceModel\City as CityResource;
use Krombox\SatShipping\Service\CityResolver;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CityResolverTest extends TestCase
{
    private CityResource&MockObject $cityResource;
    private CityResolver $cityResolver;

    protected function setUp(): void
    {
        $this->cityResource = $this->createMock(CityResource::class);
        $this->cityResolver = new CityResolver($this->cityResource);
    }

    public function testResolveReturnsNullForEmptyCity(): void
    {
        $this->cityResource->expects($this->never())->method('findActiveByDescription');

        $this->assertNull($this->cityResolver->resolve('   '));
    }

    public function testResolveNormalizesCityNameAndReturnsUniqueRef(): void
    {
        $this->cityResource->expects($this->once())
            ->method('findActiveByDescription')
            ->with('Полтава')
            ->willReturn([
                [
                    CityInterface::REF => 'city-ref-poltava',
                    CityInterface::REGION => 'ПОЛТАВСЬКА ОБЛАСТЬ',
                    CityInterface::HAS_BRANCH => 1,
                ],
            ]);

        $this->assertSame('city-ref-poltava', $this->cityResolver->resolve(' м. Полтава (Полтавська обл.) '));
    }

    public function testResolveReturnsNullWhenAmbiguousWithoutRegion(): void
    {
        $this->cityResource->expects($this->once())
            ->method('findActiveByDescription')
            ->with('Полтавка')
            ->willReturn([
                [
                    CityInterface::REF => 'ref-dnipro',
                    CityInterface::REGION => 'ДНІПРОПЕТРОВСЬКА ОБЛАСТЬ',
                    CityInterface::HAS_BRANCH => 0,
                ],
                [
                    CityInterface::REF => 'ref-sumy',
                    CityInterface::REGION => 'СУМСЬКА ОБЛАСТЬ',
                    CityInterface::HAS_BRANCH => 0,
                ],
            ]);

        $this->assertNull($this->cityResolver->resolve('Полтавка'));
    }

    public function testResolveUsesRegionToDisambiguate(): void
    {
        $this->cityResource->expects($this->once())
            ->method('findActiveByDescription')
            ->with('Полтавка')
            ->willReturn([
                [
                    CityInterface::REF => 'ref-dnipro',
                    CityInterface::REGION => 'ДНІПРОПЕТРОВСЬКА ОБЛАСТЬ',
                    CityInterface::HAS_BRANCH => 0,
                ],
                [
                    CityInterface::REF => 'ref-sumy',
                    CityInterface::REGION => 'СУМСЬКА ОБЛАСТЬ',
                    CityInterface::HAS_BRANCH => 0,
                ],
            ]);

        $this->assertSame('ref-sumy', $this->cityResolver->resolve('Полтавка', 'Сумська область'));
    }

    public function testResolveUsesSingleBranchCityWhenRegionEmpty(): void
    {
        $this->cityResource->expects($this->once())
            ->method('findActiveByDescription')
            ->with('Львів')
            ->willReturn([
                [
                    CityInterface::REF => 'ref-lviv-city',
                    CityInterface::REGION => 'ЛЬВІВСЬКА ОБЛАСТЬ',
                    CityInterface::HAS_BRANCH => 1,
                ],
                [
                    CityInterface::REF => 'ref-lviv-dnipro',
                    CityInterface::REGION => 'ДНІПРОПЕТРОВСЬКА ОБЛАСТЬ',
                    CityInterface::HAS_BRANCH => 0,
                ],
                [
                    CityInterface::REF => 'ref-lviv-mykolaiv',
                    CityInterface::REGION => 'МИКОЛАЇВСЬКА ОБЛАСТЬ',
                    CityInterface::HAS_BRANCH => 0,
                ],
            ]);

        $this->assertSame('ref-lviv-city', $this->cityResolver->resolve('Львів'));
    }

    public function testAvailabilityFlagsAreCachedPerCityRef(): void
    {
        $this->cityResource->expects($this->once())
            ->method('getServiceAvailability')
            ->with('city-ref-vyshhorod')
            ->willReturn([
                CityInterface::HAS_BRANCH => 0,
                CityInterface::HAS_DOOR_DELIVERY => 1,
            ]);

        $this->assertFalse($this->cityResolver->hasBranch('city-ref-vyshhorod'));
        $this->assertTrue($this->cityResolver->hasDoorDelivery('city-ref-vyshhorod'));
    }
}
