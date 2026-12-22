<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Service;

use Krombox\SatShipping\Api\BranchSearchInterface;
use Krombox\SatShipping\Api\Data\BranchOptionInterface;
use Krombox\SatShipping\Service\BranchOptionsProvider;
use Magento\Framework\Reflection\DataObjectProcessor;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class BranchOptionsProviderTest extends TestCase
{
    private BranchSearchInterface&MockObject $branchSearch;
    private DataObjectProcessor&MockObject $dataObjectProcessor;
    private BranchOptionsProvider $provider;

    protected function setUp(): void
    {
        $this->branchSearch = $this->createMock(BranchSearchInterface::class);
        $this->dataObjectProcessor = $this->createMock(DataObjectProcessor::class);
        $this->provider = new BranchOptionsProvider($this->branchSearch, $this->dataObjectProcessor);
    }

    public function testGetByCityRefReturnsEmptyForBlankRef(): void
    {
        $this->branchSearch->expects($this->never())->method('getByCityRef');
        $this->dataObjectProcessor->expects($this->never())->method('buildOutputDataArray');

        $this->assertSame([], $this->provider->getByCityRef(''));
        $this->assertSame([], $this->provider->getByCityRef(null));
    }

    public function testGetByCityRefSerializesBranchOptions(): void
    {
        $branch = $this->createMock(BranchOptionInterface::class);
        $expected = [
            'ref' => 'branch-1',
            'description' => 'Львів № 1',
            'address' => 'вул. Конюшинна, 21',
            'number' => '001',
        ];

        $this->branchSearch->expects($this->once())
            ->method('getByCityRef')
            ->with('city-lviv')
            ->willReturn([$branch]);

        $this->dataObjectProcessor->expects($this->once())
            ->method('buildOutputDataArray')
            ->with($branch, BranchOptionInterface::class)
            ->willReturn($expected);

        $this->assertSame([$expected], $this->provider->getByCityRef('city-lviv'));
    }
}
