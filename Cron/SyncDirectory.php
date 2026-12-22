<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Cron;

use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\Sync\DirectorySynchronizer;
use Psr\Log\LoggerInterface;

class SyncDirectory
{
    /**
     * @param Config $config
     * @param DirectorySynchronizer $synchronizer
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Config $config,
        private readonly DirectorySynchronizer $synchronizer,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @return void
     */
    public function execute(): void
    {
        if (!$this->config->isSyncEnabled()) {
            return;
        }

        try {
            $result = $this->synchronizer->sync();
            $this->logger->info(sprintf(
                'SAT Shipping directory sync completed in %.1f s: %d branches (%d deactivated), '
                . '%d cities (%d deactivated), %d failures',
                $result->duration,
                $result->branchesSynced,
                $result->deactivatedBranches,
                $result->citiesSynced,
                $result->deactivatedCities,
                $result->getFailureCount()
            ));
        } catch (\Throwable $e) {
            $this->logger->error('SAT Shipping directory sync failed: ' . $e->getMessage());
        }
    }
}
