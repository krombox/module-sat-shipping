<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Sync;

use Krombox\SatShipping\Api\ClientInterface;
use Krombox\SatShipping\Api\Data\BranchInterface;
use Krombox\SatShipping\Api\Data\Request\BranchRequestInterfaceFactory;
use Krombox\SatShipping\Model\Api\Request\BranchRequest;
use Krombox\SatShipping\Model\Api\Response\BranchResponse;
use Krombox\SatShipping\Model\ResourceModel\Branch as BranchResource;
use Krombox\SatShipping\Model\Sync\BranchSynchronizer;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class BranchSynchronizerTest extends TestCase
{
    private ClientInterface&MockObject $client;
    private BranchRequestInterfaceFactory&MockObject $branchRequestFactory;
    private BranchResource&MockObject $branchResource;
    private LoggerInterface&MockObject $logger;
    private BranchSynchronizer $synchronizer;

    protected function setUp(): void
    {
        $this->client = $this->createMock(ClientInterface::class);
        $this->branchRequestFactory = $this->createMock(BranchRequestInterfaceFactory::class);
        $this->branchResource = $this->createMock(BranchResource::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->branchRequestFactory->method('create')
            ->willReturnCallback(static fn (array $args): BranchRequest => new BranchRequest(
                language: $args['language'] ?? null
            ));

        $this->synchronizer = new BranchSynchronizer(
            $this->client,
            $this->branchRequestFactory,
            $this->branchResource,
            new Json(),
            $this->logger
        );
    }

    public function testSyncMapsUpsertsAndDeactivatesStaleBranches(): void
    {
        $branch1 = (new BranchResponse())
            ->setRef('branch-1')
            ->setCityRef('city-kyiv')
            ->setDescription('Київ № 1')
            ->setNumber('001')
            ->setAddress('вул. Гродненська, 32')
            ->setLatitude(50.443578)
            ->setLongitude(30.647352)
            ->setSchedule(['monday' => '09:00-18:00']);

        $branch2 = (new BranchResponse())
            ->setRef('branch-2')
            ->setCityRef('city-lviv')
            ->setDescription('Львів № 1')
            ->setNumber('002');

        $this->branchResource->method('countActive')->willReturn(2);
        $this->client->expects($this->once())
            ->method('getBranches')
            ->with(
                $this->callback(static fn (BranchRequest $req): bool => $req->getLanguage() === 'uk'),
                null
            )
            ->willReturn([$branch1, $branch2]);

        $this->branchResource->expects($this->once())
            ->method('bulkUpsert')
            ->with($this->callback(static function (array $rows): bool {
                return count($rows) === 2
                    && $rows[0][BranchInterface::REF] === 'branch-1'
                    && $rows[0][BranchInterface::IS_ACTIVE] === 1
                    && $rows[0][BranchInterface::SCHEDULE] === '{"monday":"09:00-18:00"}'
                    && $rows[1][BranchInterface::SCHEDULE] === null;
            }))
            ->willReturn(2);

        $this->branchResource->expects($this->once())
            ->method('deactivateStale')
            ->with('2026-01-01 00:00:00')
            ->willReturn(1);

        $result = $this->synchronizer->sync('uk', null, '2026-01-01 00:00:00');

        $this->assertSame(['branch-1', 'branch-2'], $result->branchRefs);
        $this->assertSame(['city-kyiv' => true, 'city-lviv' => true], $result->branchCityRefs);
        $this->assertSame(2, $result->synced);
        $this->assertSame(1, $result->deactivated);
        $this->assertTrue($result->cleanupDone);
    }

    public function testSyncSkipsCleanupWhenResponseLooksIncomplete(): void
    {
        $branch = (new BranchResponse())
            ->setRef('branch-1')
            ->setCityRef('city-kyiv')
            ->setDescription('Київ № 1');

        $this->branchResource->method('countActive')->willReturn(100);
        $this->client->method('getBranches')->willReturn([$branch]);
        $this->branchResource->method('bulkUpsert')->willReturn(1);
        $this->branchResource->expects($this->never())->method('deactivateStale');
        $this->logger->expects($this->once())->method('warning');

        $result = $this->synchronizer->sync('uk', null, '2026-01-01 00:00:00');

        $this->assertSame(1, $result->synced);
        $this->assertSame(0, $result->deactivated);
        $this->assertFalse($result->cleanupDone);
    }
}
