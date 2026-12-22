<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Api\Convert;

use Krombox\SatShipping\Model\Api\Convert\CounterpartySaveRequestToPayload;
use Krombox\SatShipping\Model\Api\Request\CounterpartySaveRequest;
use PHPUnit\Framework\TestCase;

class CounterpartySaveRequestToPayloadTest extends TestCase
{
    private CounterpartySaveRequestToPayload $converter;

    protected function setUp(): void
    {
        $this->converter = new CounterpartySaveRequestToPayload();
    }

    public function testConvertsRequiredFieldsAndOmitsNullAddress(): void
    {
        $request = new CounterpartySaveRequest(
            description: 'Ivan Petrenko (+380501234567)',
            phone: '+380501234567',
            town: 'city-ref-1'
        );

        $this->assertSame(
            [
                'description' => 'Ivan Petrenko (+380501234567)',
                'phone' => '+380501234567',
                'town' => 'city-ref-1',
                'counterpartyType' => 1,
            ],
            $this->converter->execute($request)
        );
    }

    public function testOmitsEmptyStringAddress(): void
    {
        $request = new CounterpartySaveRequest(
            description: 'Olena Koval',
            phone: '',
            town: 'city-ref-2',
            address: '',
            counterpartyType: 2
        );

        $this->assertSame(
            [
                'description' => 'Olena Koval',
                'phone' => '',
                'town' => 'city-ref-2',
                'counterpartyType' => 2,
            ],
            $this->converter->execute($request)
        );
    }

    public function testIncludesNonEmptyAddress(): void
    {
        $request = new CounterpartySaveRequest(
            description: 'Ivan Petrenko',
            phone: '+380501234567',
            town: 'city-ref-1',
            address: 'Main St, 10',
            counterpartyType: 1
        );

        $this->assertSame(
            [
                'description' => 'Ivan Petrenko',
                'phone' => '+380501234567',
                'town' => 'city-ref-1',
                'counterpartyType' => 1,
                'address' => 'Main St, 10',
            ],
            $this->converter->execute($request)
        );
    }
}
