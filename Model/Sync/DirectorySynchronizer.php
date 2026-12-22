<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Sync;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Lock\LockManagerInterface;

class DirectorySynchronizer
{
    public const DEFAULT_LANGUAGE = 'uk';
    private const LOCK_NAME = 'krombox_satshipping_directory_sync';

    /**
     * @param BranchSynchronizer $branchSynchronizer
     * @param CitySynchronizer $citySynchronizer
     * @param LockManagerInterface $lockManager
     */
    public function __construct(
        private readonly BranchSynchronizer $branchSynchronizer,
        private readonly CitySynchronizer $citySynchronizer,
        private readonly LockManagerInterface $lockManager
    ) {
    }

    /**
     * @param bool $branchesOnly
     * @param string $language
     * @param int|null $storeId
     * @param callable|null $onBranchProcessed
     * @return SyncResult
     * @throws LocalizedException
     */
    public function sync(
        bool $branchesOnly = false,
        string $language = self::DEFAULT_LANGUAGE,
        ?int $storeId = null,
        ?callable $onBranchProcessed = null
    ): SyncResult {
        if (!$this->lockManager->lock(self::LOCK_NAME, 0)) {
            throw new LocalizedException(__('Another SAT Shipping directory sync is already running.'));
        }

        $start = microtime(true);
        $syncStartedAt = gmdate('Y-m-d H:i:s');

        try {
            $branchResult = $this->branchSynchronizer->sync($language, $storeId, $syncStartedAt);

            if ($branchesOnly) {
                return new SyncResult(
                    branchesSynced: $branchResult->synced,
                    citiesSynced: 0,
                    deactivatedBranches: $branchResult->deactivated,
                    deactivatedCities: 0,
                    duration: round(microtime(true) - $start, 1),
                    branchesCleanupDone: $branchResult->cleanupDone,
                    citiesCleanupDone: true
                );
            }

            $cityResult = $this->citySynchronizer->sync(
                $branchResult->branchRefs,
                $branchResult->branchCityRefs,
                $language,
                $storeId,
                $syncStartedAt,
                $onBranchProcessed
            );

            return new SyncResult(
                branchesSynced: $branchResult->synced,
                citiesSynced: $cityResult->synced,
                deactivatedBranches: $branchResult->deactivated,
                deactivatedCities: $cityResult->deactivated,
                errors: $cityResult->errors,
                duration: round(microtime(true) - $start, 1),
                branchesCleanupDone: $branchResult->cleanupDone,
                citiesCleanupDone: $cityResult->cleanupDone
            );
        } finally {
            $this->lockManager->unlock(self::LOCK_NAME);
        }
    }
}
