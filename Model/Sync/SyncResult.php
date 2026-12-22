<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Sync;

readonly class SyncResult
{
    /**
     * @param int $branchesSynced
     * @param int $citiesSynced
     * @param int $deactivatedBranches
     * @param int $deactivatedCities
     * @param string[] $errors
     * @param float $duration
     * @param bool $branchesCleanupDone
     * @param bool $citiesCleanupDone
     */
    public function __construct(
        public int $branchesSynced,
        public int $citiesSynced,
        public int $deactivatedBranches,
        public int $deactivatedCities,
        public array $errors = [],
        public float $duration = 0.0,
        public bool $branchesCleanupDone = true,
        public bool $citiesCleanupDone = true
    ) {
    }

    /**
     * @return bool
     */
    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    /**
     * @return int
     */
    public function getFailureCount(): int
    {
        return count($this->errors);
    }
}
