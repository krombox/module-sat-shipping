<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Setup\Patch\Data;

use Krombox\SatShipping\Setup\Patch\Data\AddUkrainianRegionNames;
use Magento\Directory\Setup\Patch\Data\AddDataForUkraine;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AddUkrainianRegionNamesTest extends TestCase
{
    private ModuleDataSetupInterface&MockObject $moduleDataSetup;
    private AdapterInterface&MockObject $connection;
    private Select&MockObject $select;
    private AddUkrainianRegionNames $patch;

    protected function setUp(): void
    {
        $this->moduleDataSetup = $this->createMock(ModuleDataSetupInterface::class);
        $this->connection = $this->createMock(AdapterInterface::class);
        $this->select = $this->createMock(Select::class);

        $this->moduleDataSetup->method('getConnection')->willReturn($this->connection);
        $this->moduleDataSetup->method('getTable')->willReturnCallback(static fn (string $table): string => $table);
        $this->connection->method('select')->willReturn($this->select);
        $this->select->method('from')->willReturnSelf();
        $this->select->method('where')->willReturnSelf();

        $this->patch = new AddUkrainianRegionNames($this->moduleDataSetup);
    }

    public function testApplyInsertsUkrainianRegionNamesWithInsertIgnore(): void
    {
        $this->connection->method('fetchPairs')->with($this->select)->willReturn([
            'UA-30' => '1095',
            'UA-48' => '1098',
        ]);

        $this->connection->expects($this->once())
            ->method('insertArray')
            ->with(
                'directory_country_region_name',
                ['locale', 'region_id', 'name'],
                [
                    ['uk_UA', 1095, 'Київ'],
                    ['uk_UA', 1098, 'Миколаївська область'],
                ],
                AdapterInterface::INSERT_IGNORE
            );

        $this->assertSame($this->patch, $this->patch->apply());
    }

    public function testApplyDoesNotInsertWhenNoMatchingRegionsFound(): void
    {
        $this->connection->method('fetchPairs')->with($this->select)->willReturn([]);
        $this->connection->expects($this->never())->method('insertArray');

        $this->assertSame($this->patch, $this->patch->apply());
    }

    public function testGetDependenciesReturnsAddDataForUkraine(): void
    {
        $this->assertSame([AddDataForUkraine::class], AddUkrainianRegionNames::getDependencies());
    }

    public function testGetAliasesReturnsEmptyArray(): void
    {
        $this->assertSame([], $this->patch->getAliases());
    }
}
