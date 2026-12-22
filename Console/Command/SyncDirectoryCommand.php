<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Console\Command;

use Krombox\SatShipping\Model\Sync\DirectorySynchronizer;
use Magento\Framework\Exception\LocalizedException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class SyncDirectoryCommand extends Command
{
    private const OPTION_BRANCHES_ONLY = 'branches-only';
    private const OPTION_STORE = 'store';

    /**
     * @param DirectorySynchronizer $synchronizer
     * @param string|null $name
     */
    public function __construct(
        private readonly DirectorySynchronizer $synchronizer,
        ?string $name = null
    ) {
        parent::__construct($name);
    }

    /**
     * @inheritdoc
     */
    protected function configure(): void
    {
        $this->setName('krombox:satshipping:sync')
            ->setDescription('Sync SAT Shipping branches and cities into local database tables')
            ->addOption(
                self::OPTION_BRANCHES_ONLY,
                null,
                InputOption::VALUE_NONE,
                'Sync only SAT branches (getRsp) and skip cities'
            )
            ->addOption(
                self::OPTION_STORE,
                null,
                InputOption::VALUE_OPTIONAL,
                'Store ID to resolve API configuration from'
            );
    }

    /**
     * @inheritdoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $branchesOnly = (bool)$input->getOption(self::OPTION_BRANCHES_ONLY);
        $storeOption = $input->getOption(self::OPTION_STORE);
        $storeId = $storeOption !== null && $storeOption !== '' ? (int)$storeOption : null;

        $output->writeln('<info>Starting SAT Shipping directory sync...</info>');

        $progressBar = null;

        try {
            $result = $this->synchronizer->sync(
                branchesOnly: $branchesOnly,
                language: DirectorySynchronizer::DEFAULT_LANGUAGE,
                storeId: $storeId,
                onBranchProcessed: static function (int $current, int $total) use ($output, &$progressBar): void {
                    if ($progressBar === null) {
                        $progressBar = new ProgressBar($output, $total);
                        $progressBar->start();
                    }

                    $progressBar->setProgress($current);
                }
            );
        } catch (LocalizedException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');

            return Command::FAILURE;
        } finally {
            if ($progressBar instanceof ProgressBar) {
                $progressBar->finish();
                $output->writeln('');
            }
        }

        $output->writeln(sprintf(
            '<info>Sync complete in %.1f s: %d branches synced (%d deactivated), '
            . '%d cities synced (%d deactivated).</info>',
            $result->duration,
            $result->branchesSynced,
            $result->deactivatedBranches,
            $result->citiesSynced,
            $result->deactivatedCities
        ));

        if (!$result->branchesCleanupDone) {
            $output->writeln(
                '<comment>Warning: stale branches were kept because the response looked incomplete.</comment>'
            );
        }

        if (!$branchesOnly && !$result->citiesCleanupDone && !$result->hasErrors()) {
            $output->writeln(
                '<comment>Warning: stale cities were kept because the response looked incomplete.</comment>'
            );
        }

        if ($result->hasErrors()) {
            $output->writeln(sprintf(
                '<comment>Warnings: %d request(s) failed; stale city deactivation was skipped.</comment>',
                $result->getFailureCount()
            ));
            foreach ($result->errors as $error) {
                $output->writeln('<error> - ' . $error . '</error>');
            }

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
