<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Resolver;

use Krombox\SatShipping\Model\Resolver\RegionResolver;
use Magento\Directory\Model\Region;
use Magento\Directory\Model\RegionFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RegionResolverTest extends TestCase
{
    private RegionFactory&MockObject $regionFactory;
    private RegionResolver $resolver;

    protected function setUp(): void
    {
        $this->regionFactory = $this->createMock(RegionFactory::class);
        $this->resolver = new RegionResolver($this->regionFactory);
    }

    public function testResolveMapsOblastCaseInsensitively(): void
    {
        $region = $this->createMock(Region::class);
        $region->expects($this->once())->method('loadByCode')->with('UA-51', 'UA')->willReturnSelf();
        $region->method('getId')->willReturn(1099);
        $this->regionFactory->method('create')->willReturn($region);

        $this->assertSame($region, $this->resolver->resolve('ОДЕСЬКА ОБЛАСТЬ'));
    }

    public function testResolveMapsPrylukyRaionToChernihivskaOblast(): void
    {
        $region = $this->createMock(Region::class);
        $region->expects($this->once())->method('loadByCode')->with('UA-74', 'UA')->willReturnSelf();
        $region->method('getId')->willReturn(1086);
        $this->regionFactory->method('create')->willReturn($region);

        $this->assertSame($region, $this->resolver->resolve('Прилуцький р-н'));
    }

    public function testResolveReturnsNullForUnknownRegionOrNonUaCountry(): void
    {
        $this->regionFactory->expects($this->never())->method('create');

        $this->assertNull($this->resolver->resolve('Unknown region'));
        $this->assertNull($this->resolver->resolve('ОДЕСЬКА ОБЛАСТЬ', 'US'));
    }
}
