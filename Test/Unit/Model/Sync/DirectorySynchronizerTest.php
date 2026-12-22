<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Sync;

use Krombox\SatShipping\Model\Sync\BranchSynchronizer;
use Krombox\SatShipping\Model\Sync\BranchSyncResult;
use Krombox\SatShipping\Model\Sync\CitySynchronizer;
use Krombox\SatShipping\Model\Sync\CitySyncResult;
use Krombox\SatShipping\Model\Sync\DirectorySynchronizer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Lock\LockManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class DirectorySynchronizerTest extends TestCase
{
    private BranchSynchronizer&MockObject $branchSynchronizer;
    private CitySynchronizer&MockObject $citySynchronizer;
    private LockManagerInterface&MockObject $lockManager;
    private DirectorySynchronizer $synchronizer;

    protected function setUp(): void
    {
        $this->branchSynchronizer = $this->createMock(BranchSynchronizer::class);
        $this->citySynchronizer = $this->createMock(CitySynchronizer::class);
        $this->lockManager = $this->createMock(LockManagerInterface::class);

        $this->synchronizer = new DirectorySynchronizer(
            $this->branchSynchronizer,
            $this->citySynchronizer,
            $this->lockManager
        );
    }

    public function testFullSyncRunsBothSynchronizersAndReleasesLock(): void
    {
        $this->lockManager->expects($this->once())
            ->method('lock')
            ->with('krombox_satshipping_directory_sync', 0)
            ->willReturn(true);
        $this->lockManager->expects($this->once())
            ->method('unlock')
            ->with('krombox_satshipping_directory_sync');

        $this->branchSynchronizer->expects($this->once())
            ->method('sync')
            ->with('uk', 1, $this->isType('string'))
            ->willReturn(new BranchSyncResult(
                branchRefs: ['branch-1', 'branch-2'],
                branchCityRefs: ['city-1' => true],
                synced: 2,
                deactivated: 1,
                cleanupDone: true
            ));

        $this->citySynchronizer->expects($this->once())
            ->method('sync')
            ->with(['branch-1', 'branch-2'], ['city-1' => true], 'uk', 1, $this->isType('string'), null)
            ->willReturn(new CitySyncResult(
                synced: 3,
                deactivated: 2,
                cleanupDone: true,
                errors: []
            ));

        $result = $this->synchronizer->sync(storeId: 1);

        $this->assertSame(2, $result->branchesSynced);
        $this->assertSame(3, $result->citiesSynced);
        $this->assertSame(1, $result->deactivatedBranches);
        $this->assertSame(2, $result->deactivatedCities);
        $this->assertFalse($result->hasErrors());
        $this->assertSame(0, $result->getFailureCount());
        $this->assertTrue($result->branchesCleanupDone);
        $this->assertTrue($result->citiesCleanupDone);
    }

    public function testBranchesOnlySkipsCitySynchronizer(): void
    {
        $this->lockManager->method('lock')->willReturn(true);
        $this->lockManager->expects($this->once())->method('unlock');

        $this->branchSynchronizer->expects($this->once())
            ->method('sync')
            ->willReturn(new BranchSyncResult(
                branchRefs: ['branch-1'],
                branchCityRefs: ['city-1' => true],
                synced: 1,
                deactivated: 0,
                cleanupDone: true
            ));

        $this->citySynchronizer->expects($this->never())->method('sync');

        $result = $this->synchronizer->sync(branchesOnly: true);

        $this->assertSame(1, $result->branchesSynced);
        $this->assertSame(0, $result->citiesSynced);
        $this->assertFalse($result->hasErrors());
    }

    public function testThrowsWhenLockCannotBeAcquired(): void
    {
        $this->lockManager->expects($this->once())
            ->method('lock')
            ->willReturn(false);
        $this->lockManager->expects($this->never())->method('unlock');
        $this->branchSynchronizer->expects($this->never())->method('sync');
        $this->citySynchronizer->expects($this->never())->method('sync');

        $this->expectException(LocalizedException::class);

        $this->synchronizer->sync();
    }

    public function testReleasesLockWhenBranchSynchronizerThrows(): void
    {
        $this->lockManager->method('lock')->willReturn(true);
        $this->lockManager->expects($this->once())->method('unlock');

        $this->branchSynchronizer->method('sync')
            ->willThrowException(new \RuntimeException('API failure'));

        $this->expectException(\RuntimeException::class);

        $this->synchronizer->sync();
    }
}
