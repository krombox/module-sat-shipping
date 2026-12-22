<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Api\ShippingDetailsManagementInterface;
use Krombox\SatShipping\Model\GuestShippingDetailsManagement;
use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class GuestShippingDetailsManagementTest extends TestCase
{
    private MaskedQuoteIdToQuoteIdInterface&MockObject $maskedQuoteIdToQuoteId;
    private ShippingDetailsManagementInterface&MockObject $shippingDetailsManagement;
    private GuestShippingDetailsManagement $management;

    protected function setUp(): void
    {
        $this->maskedQuoteIdToQuoteId = $this->createMock(MaskedQuoteIdToQuoteIdInterface::class);
        $this->shippingDetailsManagement = $this->createMock(ShippingDetailsManagementInterface::class);

        $this->management = new GuestShippingDetailsManagement(
            $this->maskedQuoteIdToQuoteId,
            $this->shippingDetailsManagement
        );
    }

    public function testSaveResolvesMaskedIdAndDelegates(): void
    {
        $details = $this->createMock(ShippingDetailsInterface::class);

        $this->maskedQuoteIdToQuoteId->expects($this->once())
            ->method('execute')
            ->with('masked-id')
            ->willReturn(42);
        $this->shippingDetailsManagement->expects($this->once())
            ->method('save')
            ->with(42, $details)
            ->willReturn(true);

        $this->assertTrue($this->management->save('masked-id', $details));
    }
}
