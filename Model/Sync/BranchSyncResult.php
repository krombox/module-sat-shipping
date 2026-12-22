<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Sync;

readonly class BranchSyncResult
{
    /**
     * @param string[] $branchRefs
     * @param array<string, bool> $branchCityRefs
     * @param int $synced
     * @param int $deactivated
     * @param bool $cleanupDone
     */
    public function __construct(
        public array $branchRefs,
        public array $branchCityRefs,
        public int $synced,
        public int $deactivated,
        public bool $cleanupDone
    ) {
    }
}
