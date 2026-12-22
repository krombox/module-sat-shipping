<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Sync;

readonly class CitySyncResult
{
    /**
     * @param int $synced
     * @param int $deactivated
     * @param bool $cleanupDone
     * @param string[] $errors
     */
    public function __construct(
        public int $synced,
        public int $deactivated,
        public bool $cleanupDone,
        public array $errors = []
    ) {
    }
}
