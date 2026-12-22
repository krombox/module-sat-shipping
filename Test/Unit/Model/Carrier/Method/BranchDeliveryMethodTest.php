<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Carrier\Method;

use Krombox\SatShipping\Api\Data\Request\RecipientInterface;
use Krombox\SatShipping\Api\Data\Request\RecipientInterfaceFactory;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Model\Carrier\Method\BranchDeliveryMethod;
use Krombox\SatShipping\Model\Config\MethodConfig;
use Krombox\SatShipping\Service\CityResolver;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class BranchDeliveryMethodTest extends TestCase
{
    private MethodConfig&MockObject $config;
    private RecipientInterfaceFactory&MockObject $recipientFactory;
    private CityResolver&MockObject $cityResolver;
    private BranchDeliveryMethod $method;

    protected function setUp(): void
    {
        $this->config = $this->createMock(MethodConfig::class);
        $this->recipientFactory = $this->createMock(RecipientInterfaceFactory::class);
        $this->cityResolver = $this->createMock(CityResolver::class);
        $this->method = new BranchDeliveryMethod($this->config, $this->recipientFactory, $this->cityResolver);
    }

    public function testHasRecipientChecksCityRefAndBranchAvailability(): void
    {
        $this->cityResolver->method('hasBranch')
            ->willReturnMap([
                ['city-with-branch', true],
                ['city-without-branch', false],
            ]);

        $detailsWithBranch = $this->createMock(ShippingDetailsInterface::class);
        $detailsWithBranch->method('getCityRef')->willReturn('city-with-branch');

        $detailsWithoutBranch = $this->createMock(ShippingDetailsInterface::class);
        $detailsWithoutBranch->method('getCityRef')->willReturn('city-without-branch');

        $detailsWithoutCity = $this->createMock(ShippingDetailsInterface::class);
        $detailsWithoutCity->method('getCityRef')->willReturn('');

        $this->assertTrue($this->method->hasRecipient($detailsWithBranch));
        $this->assertFalse($this->method->hasRecipient($detailsWithoutBranch));
        $this->assertFalse($this->method->hasRecipient($detailsWithoutCity));
    }

    public function testResolveRecipientUsesCityRefWithoutBranchRef(): void
    {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->method('getCityRef')->willReturn('city-ref-1');

        $recipient = $this->createMock(RecipientInterface::class);
        $this->recipientFactory->expects($this->once())
            ->method('create')
            ->with([
                'deliveryToDoors' => false,
                'cityRef' => 'city-ref-1',
            ])
            ->willReturn($recipient);

        $this->assertSame($recipient, $this->method->resolveRecipient($details));
    }

    public function testResolveWaybillRecipientRequiresBranchRef(): void
    {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->method('getCityRef')->willReturn('city-ref-1');
        $details->method('getBranchRef')->willReturn(null);

        $this->expectException(LocalizedException::class);
        $this->method->resolveWaybillRecipient($details);
    }
}
