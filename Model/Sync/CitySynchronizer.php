<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Sync;

use Krombox\SatShipping\Api\ClientInterface;
use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Api\Data\Request\TownRequestInterfaceFactory;
use Krombox\SatShipping\Api\Data\Response\TownResponseInterface;
use Krombox\SatShipping\Model\ResourceModel\City as CityResource;
use Psr\Log\LoggerInterface;

class CitySynchronizer
{
    private const TOWNS_PER_BRANCH_LIMIT = 10000;
    private const MIN_SHARE_FOR_CLEANUP = 0.5;

    /**
     * @param ClientInterface $client
     * @param TownRequestInterfaceFactory $townRequestFactory
     * @param CityResource $cityResource
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ClientInterface $client,
        private readonly TownRequestInterfaceFactory $townRequestFactory,
        private readonly CityResource $cityResource,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param string[] $branchRefs
     * @param array<string, bool> $branchCityRefs
     * @param string $language
     * @param int|null $storeId
     * @param string $syncStartedAt
     * @param callable|null $onBranchProcessed
     * @return CitySyncResult
     */
    public function sync(
        array $branchRefs,
        array $branchCityRefs,
        string $language,
        ?int $storeId,
        string $syncStartedAt,
        ?callable $onBranchProcessed = null
    ): CitySyncResult {
        $storedBefore = $this->cityResource->countActive();
        $citiesByRef = [];
        $errors = [];

        $this->fetchByBranches(
            $branchRefs,
            $branchCityRefs,
            $language,
            $storeId,
            $syncStartedAt,
            $citiesByRef,
            $errors,
            $onBranchProcessed
        );

        $this->backfillMissingBranchCities(
            $branchCityRefs,
            $language,
            $storeId,
            $syncStartedAt,
            $citiesByRef,
            $errors
        );

        $synced = $this->cityResource->bulkUpsert(array_values($citiesByRef));
        $cleanupDone = $errors === []
            && $synced > 0
            && $synced >= $storedBefore * self::MIN_SHARE_FOR_CLEANUP;
        $deactivated = $cleanupDone ? $this->cityResource->deactivateStale($syncStartedAt) : 0;

        if (!$cleanupDone && $errors === [] && $storedBefore > 0) {
            $this->logger->warning(sprintf(
                'SAT Shipping city sync: %d rows received, %d stored before; stale cities kept',
                $synced,
                $storedBefore
            ));
        }

        return new CitySyncResult(
            synced: $synced,
            deactivated: $deactivated,
            cleanupDone: $cleanupDone,
            errors: $errors
        );
    }

    /**
     * @param string[] $branchRefs
     * @param array<string, bool> $branchCityRefs
     * @param string $language
     * @param int|null $storeId
     * @param string $syncStartedAt
     * @param array<string, array<string, mixed>> $citiesByRef
     * @param string[] $errors
     * @param callable|null $onBranchProcessed
     * @return void
     */
    private function fetchByBranches(
        array $branchRefs,
        array $branchCityRefs,
        string $language,
        ?int $storeId,
        string $syncStartedAt,
        array &$citiesByRef,
        array &$errors,
        ?callable $onBranchProcessed
    ): void {
        $totalBranches = count($branchRefs);

        foreach ($branchRefs as $index => $branchRef) {
            try {
                $townRequest = $this->townRequestFactory->create([
                    'language' => $language,
                    'rsp' => $branchRef,
                    'limit' => self::TOWNS_PER_BRANCH_LIMIT,
                ]);
                $towns = $this->client->getTowns($townRequest, $storeId);
                foreach ($towns as $town) {
                    $citiesByRef[$town->getRef()] = $this->mapRow($town, $branchCityRefs, $syncStartedAt);
                }
            } catch (\Throwable $e) {
                $message = sprintf('Failed to fetch towns for branch %s: %s', $branchRef, $e->getMessage());
                $errors[] = $message;
                $this->logger->warning('SAT Shipping sync: ' . $message);
            }

            if ($onBranchProcessed !== null) {
                $onBranchProcessed($index + 1, $totalBranches, $branchRef);
            }
        }
    }

    /**
     * @param array<string, bool> $branchCityRefs
     * @param string $language
     * @param int|null $storeId
     * @param string $syncStartedAt
     * @param array<string, array<string, mixed>> $citiesByRef
     * @param string[] $errors
     * @return void
     */
    private function backfillMissingBranchCities(
        array $branchCityRefs,
        string $language,
        ?int $storeId,
        string $syncStartedAt,
        array &$citiesByRef,
        array &$errors
    ): void {
        foreach (array_keys($branchCityRefs) as $cityRef) {
            if (isset($citiesByRef[$cityRef])) {
                continue;
            }

            try {
                $townRequest = $this->townRequestFactory->create([
                    'language' => $language,
                    'ref' => $cityRef,
                ]);
                $towns = $this->client->getTowns($townRequest, $storeId);
                $town = reset($towns);

                if ($town instanceof TownResponseInterface) {
                    $citiesByRef[$town->getRef()] = $this->mapRow($town, $branchCityRefs, $syncStartedAt);
                    $this->logger->debug(sprintf(
                        'SAT Shipping sync: backfilled city %s (%s)',
                        $town->getRef(),
                        $town->getDescription()
                    ));
                } else {
                    $this->logger->warning(sprintf(
                        'SAT Shipping sync: backfill returned no town for city %s',
                        $cityRef
                    ));
                }
            } catch (\Throwable $e) {
                $message = sprintf('Failed to backfill city %s: %s', $cityRef, $e->getMessage());
                $errors[] = $message;
                $this->logger->warning('SAT Shipping sync: ' . $message);
            }
        }
    }

    /**
     * @param TownResponseInterface $town
     * @param array<string, bool> $branchCityRefs
     * @param string $timestamp
     * @return array<string, mixed>
     */
    private function mapRow(TownResponseInterface $town, array $branchCityRefs, string $timestamp): array
    {
        $services = $town->getServices();
        $hasBranch = in_array('branch', $services, true) || isset($branchCityRefs[$town->getRef()]);
        $hasDoorDelivery = in_array('door', $services, true) || in_array('deliveryDoor', $services, true);

        return [
            CityInterface::REF => $town->getRef(),
            CityInterface::RSP_REF => $town->getRspRef(),
            CityInterface::DESCRIPTION => $town->getDescription(),
            CityInterface::DISTRICT => $town->getDistrict(),
            CityInterface::REGION => $town->getRegion(),
            CityInterface::HAS_BRANCH => $hasBranch ? 1 : 0,
            CityInterface::HAS_DOOR_DELIVERY => $hasDoorDelivery ? 1 : 0,
            CityInterface::IS_ACTIVE => 1,
            CityInterface::UPDATED_AT => $timestamp,
        ];
    }
}
