<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Api\Convert;

use Krombox\SatShipping\Model\Api\Convert\CalculateRequestToPayload;
use Krombox\SatShipping\Model\Api\Request\CalculateRequest;
use Krombox\SatShipping\Model\Api\Request\CargoUnit;
use Krombox\SatShipping\Model\Api\Request\Recipient;
use Krombox\SatShipping\Model\Api\Request\Sender;
use Krombox\SatShipping\Model\CargoType;
use PHPUnit\Framework\TestCase;

class CalculateRequestToPayloadTest extends TestCase
{
    private CalculateRequestToPayload $converter;

    protected function setUp(): void
    {
        $this->converter = new CalculateRequestToPayload();
    }

    public function testConvertsMinimalRequestWithoutOptionalFields(): void
    {
        $request = new CalculateRequest(
            sender: new Sender(city: 'sender-city', fromDoors: false),
            recipient: new Recipient(deliveryToDoors: false),
            units: [
                new CargoUnit(
                    weight: 2.5,
                    declaredCost: 500.0,
                    cargoType: CargoType::PARCEL->value
                ),
            ]
        );

        $this->assertSame(
            [
                'townSender' => 'sender-city',
                'departure' => false,
                'delivery' => false,
                'isDetailingByUnits' => true,
                'units' => [
                    'rows' => [
                        [
                            'weight' => 2.5,
                            'declaredCost' => 500.0,
                            'cargoType' => CargoType::PARCEL->value,
                        ],
                    ],
                ],
            ],
            $this->converter->execute($request)
        );
    }

    public function testIncludesOptionalRecipientRefsAndUnitDetails(): void
    {
        $request = new CalculateRequest(
            sender: new Sender(city: 'sender-city', fromDoors: true),
            recipient: new Recipient(
                deliveryToDoors: true,
                branchRef: 'branch-ref-1',
                cityRef: 'city-ref-1'
            ),
            units: [
                new CargoUnit(
                    weight: 10.0,
                    declaredCost: 1200.5,
                    cargoType: CargoType::PARCEL->value,
                    description: 'Electronics',
                    length: 40.0,
                    width: 30.0,
                    height: 20.0
                ),
                new CargoUnit(
                    weight: 1.0,
                    declaredCost: 100.0,
                    cargoType: CargoType::DOCUMENTS->value,
                    description: '',
                    length: 0.0,
                    width: null,
                    height: null
                ),
            ]
        );

        $this->assertSame(
            [
                'townSender' => 'sender-city',
                'departure' => true,
                'delivery' => true,
                'isDetailingByUnits' => true,
                'units' => [
                    'rows' => [
                        [
                            'weight' => 10.0,
                            'declaredCost' => 1200.5,
                            'cargoType' => CargoType::PARCEL->value,
                            'description' => 'Electronics',
                            'length' => 40.0,
                            'width' => 30.0,
                            'height' => 20.0,
                        ],
                        [
                            'weight' => 1.0,
                            'declaredCost' => 100.0,
                            'cargoType' => CargoType::DOCUMENTS->value,
                            'description' => '',
                            'length' => 0.0,
                        ],
                    ],
                ],
                'rspRecipient' => 'branch-ref-1',
                'townRecipient' => 'city-ref-1',
            ],
            $this->converter->execute($request)
        );
    }

    public function testHandlesEmptyUnitsArray(): void
    {
        $request = new CalculateRequest(
            sender: new Sender(city: 'sender-city', fromDoors: false),
            recipient: new Recipient(deliveryToDoors: false, cityRef: 'city-ref-1'),
            units: []
        );

        $payload = $this->converter->execute($request);

        $this->assertSame(['rows' => []], $payload['units']);
        $this->assertArrayNotHasKey('rspRecipient', $payload);
        $this->assertSame('city-ref-1', $payload['townRecipient']);
    }
}
