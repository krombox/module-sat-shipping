<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Sync;

use Krombox\SatShipping\Api\ClientInterface;
use Krombox\SatShipping\Api\Data\BranchInterface;
use Krombox\SatShipping\Api\Data\Request\BranchRequestInterfaceFactory;
use Krombox\SatShipping\Api\Data\Response\BranchResponseInterface;
use Krombox\SatShipping\Model\ResourceModel\Branch as BranchResource;
use Magento\Framework\Serialize\Serializer\Json;
use Psr\Log\LoggerInterface;

class BranchSynchronizer
{
    private const MIN_SHARE_FOR_CLEANUP = 0.5;

    /**
     * @param ClientInterface $client
     * @param BranchRequestInterfaceFactory $branchRequestFactory
     * @param BranchResource $branchResource
     * @param Json $serializer
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ClientInterface $client,
        private readonly BranchRequestInterfaceFactory $branchRequestFactory,
        private readonly BranchResource $branchResource,
        private readonly Json $serializer,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param string $language
     * @param int|null $storeId
     * @param string $syncStartedAt
     * @return BranchSyncResult
     */
    public function sync(string $language, ?int $storeId, string $syncStartedAt): BranchSyncResult
    {
        $storedBefore = $this->branchResource->countActive();
        $branchRequest = $this->branchRequestFactory->create([
            'language' => $language,
        ]);
        $branches = $this->client->getBranches($branchRequest, $storeId);

        $branchRows = [];
        $branchCityRefs = [];

        foreach ($branches as $branch) {
            $ref = $branch->getRef();
            $branchRows[$ref] = $this->mapRow($branch, $syncStartedAt);
            $branchCityRefs[$branch->getCityRef()] = true;
        }

        $synced = $this->branchResource->bulkUpsert(array_values($branchRows));
        $cleanupDone = $synced > 0 && $synced >= $storedBefore * self::MIN_SHARE_FOR_CLEANUP;
        $deactivated = $cleanupDone ? $this->branchResource->deactivateStale($syncStartedAt) : 0;

        if (!$cleanupDone && $storedBefore > 0) {
            $this->logger->warning(sprintf(
                'SAT Shipping branch sync: %d rows received, %d stored before; stale branches kept',
                $synced,
                $storedBefore
            ));
        }

        return new BranchSyncResult(
            branchRefs: array_keys($branchRows),
            branchCityRefs: $branchCityRefs,
            synced: $synced,
            deactivated: $deactivated,
            cleanupDone: $cleanupDone
        );
    }

    /**
     * @param BranchResponseInterface $branch
     * @param string $timestamp
     * @return array<string, mixed>
     */
    private function mapRow(BranchResponseInterface $branch, string $timestamp): array
    {
        return [
            BranchInterface::REF => $branch->getRef(),
            BranchInterface::CITY_REF => $branch->getCityRef(),
            BranchInterface::NUMBER => $branch->getNumber(),
            BranchInterface::DESCRIPTION => $branch->getDescription(),
            BranchInterface::ADDRESS => $branch->getAddress(),
            BranchInterface::PHONE => $branch->getPhone(),
            BranchInterface::DELIVERY_PHONE => $branch->getDeliveryPhone(),
            BranchInterface::EMAIL => $branch->getEmail(),
            BranchInterface::LATITUDE => $branch->getLatitude(),
            BranchInterface::LONGITUDE => $branch->getLongitude(),
            BranchInterface::OWNER => $branch->getOwner(),
            BranchInterface::SCHEDULE => $this->encodeJson($branch->getSchedule()),
            BranchInterface::LIMITS => $this->encodeJson($branch->getLimits()),
            BranchInterface::DELIVERY_LIMITS => $this->encodeJson($branch->getDeliveryLimits()),
            BranchInterface::IS_ACTIVE => 1,
            BranchInterface::UPDATED_AT => $timestamp,
        ];
    }

    /**
     * @param array<string, mixed> $value
     * @return string|null
     */
    private function encodeJson(array $value): ?string
    {
        if ($value === []) {
            return null;
        }

        return (string)$this->serializer->serialize($value);
    }
}
