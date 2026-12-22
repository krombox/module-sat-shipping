<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Sync;

use Krombox\SatShipping\Api\ClientInterface;
use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Api\Data\Request\TownRequestInterfaceFactory;
use Krombox\SatShipping\Exception\ApiException;
use Krombox\SatShipping\Model\Api\Request\TownRequest;
use Krombox\SatShipping\Model\Api\Response\TownResponse;
use Krombox\SatShipping\Model\ResourceModel\City as CityResource;
use Krombox\SatShipping\Model\Sync\CitySynchronizer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class CitySynchronizerTest extends TestCase
{
    private ClientInterface&MockObject $client;
    private TownRequestInterfaceFactory&MockObject $townRequestFactory;
    private CityResource&MockObject $cityResource;
    private LoggerInterface&MockObject $logger;
    private CitySynchronizer $synchronizer;

    protected function setUp(): void
    {
        $this->client = $this->createMock(ClientInterface::class);
        $this->townRequestFactory = $this->createMock(TownRequestInterfaceFactory::class);
        $this->cityResource = $this->createMock(CityResource::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->townRequestFactory->method('create')
            ->willReturnCallback(static fn (array $args): TownRequest => new TownRequest(
                language: $args['language'] ?? null,
                searchString: $args['searchString'] ?? null,
                rsp: $args['rsp'] ?? null,
                ref: $args['ref'] ?? null,
                limit: $args['limit'] ?? null
            ));

        $this->synchronizer = new CitySynchronizer(
            $this->client,
            $this->townRequestFactory,
            $this->cityResource,
            $this->logger
        );
    }

    public function testSyncDeduplicatesCitiesBackfillsMissingAndReportsProgress(): void
    {
        $kyivTown = (new TownResponse())
            ->setRef('city-kyiv')
            ->setDescription('Київ')
            ->setRspRef('branch-1')
            ->setDistrict('місто')
            ->setRegion('КИЇВСЬКА ОБЛАСТЬ')
            ->setServices(['branch', 'door']);

        $villageTown = (new TownResponse())
            ->setRef('city-village')
            ->setDescription('Погреби')
            ->setRspRef('branch-1')
            ->setDistrict('Броварський район')
            ->setRegion('КИЇВСЬКА ОБЛАСТЬ')
            ->setServices(['deliveryDoor']);

        $lvivTown = (new TownResponse())
            ->setRef('city-missing')
            ->setDescription('Львів')
            ->setRspRef('branch-2')
            ->setDistrict('місто')
            ->setRegion('ЛЬВІВСЬКА ОБЛАСТЬ');

        $this->cityResource->method('countActive')->willReturn(3);
        $this->client->expects($this->exactly(3))
            ->method('getTowns')
            ->willReturnCallback(
                static function (TownRequest $request) use ($kyivTown, $villageTown, $lvivTown): array {
                    if ($request->getRsp() === 'branch-1') {
                        return [$kyivTown, $villageTown];
                    }
                    if ($request->getRsp() === 'branch-2') {
                        return [$kyivTown];
                    }
                    if ($request->getRef() === 'city-missing') {
                        return [$lvivTown];
                    }

                    return [];
                }
            );

        $this->cityResource->expects($this->once())
            ->method('bulkUpsert')
            ->with($this->callback(static function (array $rows): bool {
                if (count($rows) !== 3) {
                    return false;
                }

                $byRef = [];
                foreach ($rows as $row) {
                    $byRef[$row[CityInterface::REF]] = $row;
                }

                return $byRef['city-kyiv'][CityInterface::HAS_BRANCH] === 1
                    && $byRef['city-kyiv'][CityInterface::HAS_DOOR_DELIVERY] === 1
                    && $byRef['city-village'][CityInterface::HAS_BRANCH] === 0
                    && $byRef['city-village'][CityInterface::HAS_DOOR_DELIVERY] === 1
                    && $byRef['city-missing'][CityInterface::HAS_BRANCH] === 1;
            }))
            ->willReturn(3);

        $this->cityResource->expects($this->once())
            ->method('deactivateStale')
            ->with('2026-01-01 00:00:00')
            ->willReturn(2);

        $progressCalls = [];
        $result = $this->synchronizer->sync(
            ['branch-1', 'branch-2'],
            ['city-kyiv' => true, 'city-missing' => true],
            'uk',
            null,
            '2026-01-01 00:00:00',
            static function (int $current, int $total, string $branchRef) use (&$progressCalls): void {
                $progressCalls[] = [$current, $total, $branchRef];
            }
        );

        $this->assertSame(3, $result->synced);
        $this->assertSame(2, $result->deactivated);
        $this->assertTrue($result->cleanupDone);
        $this->assertSame([], $result->errors);
        $this->assertSame(
            [[1, 2, 'branch-1'], [2, 2, 'branch-2']],
            $progressCalls
        );
    }

    public function testSyncSkipsDeactivationWhenBranchRequestFails(): void
    {
        $this->cityResource->method('countActive')->willReturn(10);
        $this->client->method('getTowns')
            ->willReturnCallback(static function (TownRequest $request): array {
                if ($request->getRsp() !== null) {
                    throw new ApiException(__('Timeout'));
                }

                return [];
            });

        $this->cityResource->method('bulkUpsert')->willReturn(0);
        $this->cityResource->expects($this->never())->method('deactivateStale');
        $this->logger->expects($this->atLeastOnce())->method('warning');

        $result = $this->synchronizer->sync(
            ['branch-1'],
            ['city-1' => true],
            'uk',
            null,
            '2026-01-01 00:00:00'
        );

        $this->assertSame(0, $result->deactivated);
        $this->assertFalse($result->cleanupDone);
        $this->assertCount(1, $result->errors);
    }

    public function testSyncSkipsCleanupWhenResponseLooksIncomplete(): void
    {
        $town = (new TownResponse())
            ->setRef('city-1')
            ->setDescription('Київ')
            ->setRspRef('branch-1');

        $this->cityResource->method('countActive')->willReturn(100);
        $this->client->method('getTowns')->willReturn([$town]);
        $this->cityResource->method('bulkUpsert')->willReturn(1);
        $this->cityResource->expects($this->never())->method('deactivateStale');
        $this->logger->expects($this->once())->method('warning');

        $result = $this->synchronizer->sync(
            ['branch-1'],
            ['city-1' => true],
            'uk',
            null,
            '2026-01-01 00:00:00'
        );

        $this->assertSame(1, $result->synced);
        $this->assertSame(0, $result->deactivated);
        $this->assertFalse($result->cleanupDone);
        $this->assertSame([], $result->errors);
    }
}
