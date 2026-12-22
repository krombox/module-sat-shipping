<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Api;

use Krombox\SatShipping\Api\Data\Response\BranchResponseInterface;
use Krombox\SatShipping\Api\Data\Response\BranchResponseInterfaceFactory;
use Krombox\SatShipping\Api\Data\Response\CalculationResponseInterface;
use Krombox\SatShipping\Api\Data\Response\CalculationResponseInterfaceFactory;
use Krombox\SatShipping\Api\Data\Response\CounterpartyResponseInterface;
use Krombox\SatShipping\Api\Data\Response\CounterpartyResponseInterfaceFactory;
use Krombox\SatShipping\Api\Data\Response\TownResponseInterface;
use Krombox\SatShipping\Api\Data\Response\TownResponseInterfaceFactory;
use Krombox\SatShipping\Api\Data\Response\WaybillResponseInterface;
use Krombox\SatShipping\Api\Data\Response\WaybillResponseInterfaceFactory;
use Krombox\SatShipping\Model\Api\Response\BranchResponse;
use Krombox\SatShipping\Model\Api\Response\CalculationResponse;
use Krombox\SatShipping\Model\Api\Response\CounterpartyResponse;
use Krombox\SatShipping\Model\Api\Response\TownResponse;
use Krombox\SatShipping\Model\Api\Response\WaybillResponse;
use Krombox\SatShipping\Model\Api\ResponseMapper;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ResponseMapperTest extends TestCase
{
    private BranchResponseInterfaceFactory&MockObject $branchFactory;
    private TownResponseInterfaceFactory&MockObject $townFactory;
    private CalculationResponseInterfaceFactory&MockObject $calculationFactory;
    private WaybillResponseInterfaceFactory&MockObject $waybillFactory;
    private CounterpartyResponseInterfaceFactory&MockObject $counterpartyFactory;
    private ResponseMapper $mapper;

    protected function setUp(): void
    {
        $this->branchFactory = $this->createMock(BranchResponseInterfaceFactory::class);
        $this->townFactory = $this->createMock(TownResponseInterfaceFactory::class);
        $this->calculationFactory = $this->createMock(CalculationResponseInterfaceFactory::class);
        $this->waybillFactory = $this->createMock(WaybillResponseInterfaceFactory::class);
        $this->counterpartyFactory = $this->createMock(CounterpartyResponseInterfaceFactory::class);

        $this->branchFactory->method('create')->willReturnCallback(
            static fn (array $args): BranchResponseInterface => new BranchResponse($args['data'])
        );
        $this->townFactory->method('create')->willReturnCallback(
            static fn (array $args): TownResponseInterface => new TownResponse($args['data'])
        );
        $this->calculationFactory->method('create')->willReturnCallback(
            static fn (array $args): CalculationResponseInterface => new CalculationResponse($args['data'])
        );
        $this->waybillFactory->method('create')->willReturnCallback(
            static fn (array $args): WaybillResponseInterface => new WaybillResponse($args['data'])
        );
        $this->counterpartyFactory->method('create')->willReturnCallback(
            static fn (array $args): CounterpartyResponseInterface => new CounterpartyResponse($args['data'])
        );

        $this->mapper = new ResponseMapper(
            $this->branchFactory,
            $this->townFactory,
            $this->calculationFactory,
            $this->waybillFactory,
            $this->counterpartyFactory
        );
    }

    public function testMapBranchesNormalizesStringsTownRefAndSchedule(): void
    {
        $branches = $this->mapper->mapBranches([
            'invalid-non-array',
            [
                BranchResponseInterface::REF => '  branch-1  ',
                BranchResponseInterface::CITY_REF => '   ',
                'town' => ['ref' => '  city-1  '],
                BranchResponseInterface::DESCRIPTION => ' Kyiv #1 ',
                BranchResponseInterface::ADDRESS => '   ',
                BranchResponseInterface::LATITUDE => 50.45,
                BranchResponseInterface::SCHEDULE => [
                    'mon' => ['from' => '09:00', 'to' => '18:00'],
                    'sun' => 'closed',
                    'sat' => ['from' => '10:00'],
                ],
            ],
            [
                BranchResponseInterface::REF => 'branch-2',
                BranchResponseInterface::CITY_REF => 'city-explicit',
                'town' => ['ref' => 'city-ignored'],
                BranchResponseInterface::DESCRIPTION => 'Lviv #1',
            ],
            // Missing required fields after trimming -> skipped
            [
                BranchResponseInterface::REF => '   ',
                BranchResponseInterface::CITY_REF => 'city-1',
                BranchResponseInterface::DESCRIPTION => 'No Ref',
            ],
            [
                BranchResponseInterface::REF => 'branch-no-city',
                'town' => ['ref' => '   '],
                BranchResponseInterface::DESCRIPTION => 'No City',
            ],
            [
                BranchResponseInterface::REF => 'branch-no-desc',
                BranchResponseInterface::CITY_REF => 'city-1',
                BranchResponseInterface::DESCRIPTION => '',
            ],
        ]);

        $this->assertCount(2, $branches);

        $this->assertSame('branch-1', $branches[0]->getRef());
        $this->assertSame('city-1', $branches[0]->getCityRef());
        $this->assertSame('Kyiv #1', $branches[0]->getDescription());
        $this->assertNull($branches[0]->getAddress());
        $this->assertSame(50.45, $branches[0]->getLatitude());
        $this->assertSame(
            [
                'mon' => '09:00-18:00',
                'sun' => 'closed',
                'sat' => ['from' => '10:00'],
            ],
            $branches[0]->getSchedule()
        );

        $this->assertSame('branch-2', $branches[1]->getRef());
        $this->assertSame('city-explicit', $branches[1]->getCityRef());
        $this->assertSame('Lviv #1', $branches[1]->getDescription());
    }

    public function testMapTownsNormalizesAndResolvesMainRspRef(): void
    {
        $towns = $this->mapper->mapTowns([
            123,
            [
                TownResponseInterface::REF => ' town-1 ',
                TownResponseInterface::DESCRIPTION => ' Kyiv ',
                TownResponseInterface::RSP_REF => '  ',
                'mainRsp' => ['ref' => ' rsp-1 '],
                TownResponseInterface::REGION => '   ',
            ],
            [
                TownResponseInterface::REF => 'town-2',
                TownResponseInterface::DESCRIPTION => 'Odesa',
                TownResponseInterface::RSP_REF => 'rsp-explicit',
                'mainRsp' => ['ref' => 'rsp-ignored'],
            ],
            [
                TownResponseInterface::REF => 'town-3',
                TownResponseInterface::DESCRIPTION => 'No RSP',
                'mainRsp' => ['ref' => '   '],
            ],
            [
                TownResponseInterface::REF => '',
                TownResponseInterface::DESCRIPTION => 'Missing Ref',
            ],
            [
                TownResponseInterface::REF => 'town-no-desc',
                TownResponseInterface::DESCRIPTION => '   ',
            ],
        ]);

        $this->assertCount(3, $towns);

        $this->assertSame('town-1', $towns[0]->getRef());
        $this->assertSame('Kyiv', $towns[0]->getDescription());
        $this->assertSame('rsp-1', $towns[0]->getRspRef());
        $this->assertNull($towns[0]->getRegion());

        $this->assertSame('rsp-explicit', $towns[1]->getRspRef());
        $this->assertNull($towns[2]->getRspRef());
    }

    public function testMapCalculationWaybillAndCounterpartyPassDataToFactories(): void
    {
        $calculation = $this->mapper->mapCalculation(['cost' => 150.25, 'currency' => 'UAH']);
        $this->assertSame(150.25, $calculation->getCost());
        $this->assertSame(['cost' => 150.25, 'currency' => 'UAH'], $calculation->getRawData());

        $waybill = $this->mapper->mapWaybill(['number' => 'SAT-100', 'ref' => 'wb-ref']);
        $this->assertSame('SAT-100', $waybill->getNumber());
        $this->assertSame('wb-ref', $waybill->getRef());

        $counterparty = $this->mapper->mapCounterparty(['ref' => 'cp-1', 'description' => 'Ivan']);
        $this->assertSame('cp-1', $counterparty->getRef());
        $this->assertSame('Ivan', $counterparty->getDescription());
    }

    public function testMapCounterpartiesSkipsNonArraysAndEmptyRefs(): void
    {
        $counterparties = $this->mapper->mapCounterparties([
            null,
            'string',
            ['ref' => '', 'description' => 'Empty Ref'],
            ['description' => 'Missing Ref'],
            ['ref' => 'cp-1', 'description' => 'Valid 1'],
            ['ref' => 'cp-2', 'description' => 'Valid 2'],
        ]);

        $this->assertCount(2, $counterparties);
        $this->assertSame('cp-1', $counterparties[0]->getRef());
        $this->assertSame('cp-2', $counterparties[1]->getRef());
    }
}
