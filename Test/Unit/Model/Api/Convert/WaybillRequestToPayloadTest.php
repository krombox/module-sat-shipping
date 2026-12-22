<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Api\Convert;

use Krombox\SatShipping\Model\Api\Convert\CalculateRequestToPayload;
use Krombox\SatShipping\Model\Api\Convert\WaybillRequestToPayload;
use Krombox\SatShipping\Model\Api\Request\CargoUnit;
use Krombox\SatShipping\Model\Api\Request\Recipient;
use Krombox\SatShipping\Model\Api\Request\Sender;
use Krombox\SatShipping\Model\Api\Request\WaybillRequest;
use Krombox\SatShipping\Model\CargoType;
use Krombox\SatShipping\Model\PayerType;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class WaybillRequestToPayloadTest extends TestCase
{
    private CalculateRequestToPayload&MockObject $calculateConverter;
    private WaybillRequestToPayload $converter;

    protected function setUp(): void
    {
        $this->calculateConverter = $this->createMock(CalculateRequestToPayload::class);
        $this->converter = new WaybillRequestToPayload($this->calculateConverter);
    }

    public function testMergesBasePayloadWithWaybillFieldsAndOmitsNullOptionals(): void
    {
        $request = new WaybillRequest(
            sender: new Sender(city: 'sender-city', fromDoors: false),
            recipient: new Recipient(deliveryToDoors: false, branchRef: 'branch-ref-1'),
            units: [new CargoUnit(weight: 1.0, declaredCost: 200.0, cargoType: CargoType::PARCEL->value)],
            externalId: '000000001-1',
            payerType: PayerType::SENDER->value,
            paymentMethod: 'Cash'
        );

        $this->calculateConverter->expects($this->once())
            ->method('execute')
            ->with($request)
            ->willReturn(['townSender' => 'sender-city']);

        $this->assertSame(
            [
                'townSender' => 'sender-city',
                'ID' => '000000001-1',
                'payerType' => PayerType::SENDER->value,
                'paymentMethod' => 'Cash',
            ],
            $this->converter->execute($request)
        );
    }

    public function testIncludesAllOptionalSenderAndRecipientFields(): void
    {
        $request = new WaybillRequest(
            sender: new Sender(
                city: 'sender-city',
                fromDoors: true,
                address: 'Sender St, 1',
                branchRef: 'sender-branch-1'
            ),
            recipient: new Recipient(
                deliveryToDoors: true,
                cityRef: 'recipient-city',
                address: 'Recipient Ave, 5',
                ref: 'counterparty-ref-1',
                phone: '+380501112233',
                contactName: 'John Doe'
            ),
            units: [],
            externalId: '000000002-1',
            payerType: PayerType::RECIPIENT->value,
            paymentMethod: 'NonCash'
        );

        $this->calculateConverter->method('execute')
            ->with($request)
            ->willReturn(['townSender' => 'sender-city', 'delivery' => true]);

        $this->assertSame(
            [
                'townSender' => 'sender-city',
                'delivery' => true,
                'ID' => '000000002-1',
                'payerType' => PayerType::RECIPIENT->value,
                'paymentMethod' => 'NonCash',
                'recipient' => 'counterparty-ref-1',
                'recipientPhone' => '+380501112233',
                'contactRecipient' => 'John Doe',
                'senderAddress' => 'Sender St, 1',
                'rspSender' => 'sender-branch-1',
                'recipientAddress' => 'Recipient Ave, 5',
            ],
            $this->converter->execute($request)
        );
    }

    public function testPreservesNonNullEmptyStringOptionalFields(): void
    {
        $request = new WaybillRequest(
            sender: new Sender(city: 'sender-city', fromDoors: false, address: ''),
            recipient: new Recipient(deliveryToDoors: false, phone: ''),
            units: [],
            externalId: '000000003-1',
            payerType: PayerType::SENDER->value,
            paymentMethod: 'Cash'
        );

        $this->calculateConverter->method('execute')->willReturn([]);

        $payload = $this->converter->execute($request);

        $this->assertSame('', $payload['senderAddress']);
        $this->assertSame('', $payload['recipientPhone']);
        $this->assertArrayNotHasKey('recipient', $payload);
        $this->assertArrayNotHasKey('rspSender', $payload);
        $this->assertArrayNotHasKey('recipientAddress', $payload);
    }
}
