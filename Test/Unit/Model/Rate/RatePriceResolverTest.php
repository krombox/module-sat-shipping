<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Rate;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodInterface;
use Krombox\SatShipping\Model\Config\MethodConfig;
use Krombox\SatShipping\Model\Rate\RateCalculator;
use Krombox\SatShipping\Model\Rate\RateContext;
use Krombox\SatShipping\Model\Rate\RatePriceResolver;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RatePriceResolverTest extends TestCase
{
    private RateCalculator&MockObject $rateCalculator;
    private DeliveryMethodInterface&MockObject $method;
    private MethodConfig&MockObject $config;
    private RatePriceResolver $resolver;

    protected function setUp(): void
    {
        $this->rateCalculator = $this->createMock(RateCalculator::class);
        $this->method = $this->createMock(DeliveryMethodInterface::class);
        $this->config = $this->createMock(MethodConfig::class);
        $this->method->method('getConfig')->willReturn($this->config);

        $this->resolver = new RatePriceResolver($this->rateCalculator);
    }

    public function testResolveReturnsZeroWhenSubtotalMeetsFreeShippingThreshold(): void
    {
        $this->config->method('getFreeShippingThreshold')->with(1)->willReturn(1000.0);
        $this->config->expects($this->never())->method('isDynamic');
        $this->rateCalculator->expects($this->never())->method('calculate');

        $context = new RateContext(1, 'UA', 2.0, 1200.0, 1000.0, null);

        $this->assertSame(0.0, $this->resolver->resolve($this->method, $context));
    }

    public function testResolveReturnsFixedPriceWhenNotDynamic(): void
    {
        $this->config->method('getFreeShippingThreshold')->with(1)->willReturn(1000.0);
        $this->config->method('isDynamic')->with(1)->willReturn(false);
        $this->config->method('getFixedPrice')->with(1)->willReturn(150.0);
        $this->rateCalculator->expects($this->never())->method('calculate');

        $context = new RateContext(1, 'UA', 2.0, 500.0, 500.0, null);

        $this->assertSame(150.0, $this->resolver->resolve($this->method, $context));
    }

    public function testResolveReturnsZeroWhenDynamicAndShippingDetailsMissing(): void
    {
        $this->config->method('getFreeShippingThreshold')->willReturn(null);
        $this->config->method('isDynamic')->willReturn(true);
        $this->rateCalculator->expects($this->never())->method('calculate');

        $context = new RateContext(1, 'UA', 2.0, 500.0, 500.0, null);

        $this->assertSame(0.0, $this->resolver->resolve($this->method, $context));
    }

    public function testResolveReturnsZeroWhenDynamicAndRecipientUnavailable(): void
    {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $this->config->method('getFreeShippingThreshold')->willReturn(null);
        $this->config->method('isDynamic')->willReturn(true);
        $this->method->method('hasRecipient')->with($details)->willReturn(false);
        $this->rateCalculator->expects($this->never())->method('calculate');

        $context = new RateContext(1, 'UA', 2.0, 500.0, 500.0, $details);

        $this->assertSame(0.0, $this->resolver->resolve($this->method, $context));
    }

    public function testResolveReturnsCalculatedPriceWhenDynamic(): void
    {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $this->config->method('getFreeShippingThreshold')->willReturn(null);
        $this->config->method('isDynamic')->willReturn(true);
        $this->method->method('hasRecipient')->with($details)->willReturn(true);

        $context = new RateContext(1, 'UA', 2.0, 500.0, 500.0, $details);
        $this->rateCalculator->expects($this->once())
            ->method('calculate')
            ->with($this->method, $context)
            ->willReturn(245.5);

        $this->assertSame(245.5, $this->resolver->resolve($this->method, $context));
    }

    public function testResolveReturnsNullWhenCalculatorReturnsNull(): void
    {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $this->config->method('getFreeShippingThreshold')->willReturn(null);
        $this->config->method('isDynamic')->willReturn(true);
        $this->method->method('hasRecipient')->with($details)->willReturn(true);
        $this->rateCalculator->method('calculate')->willReturn(null);

        $context = new RateContext(1, 'UA', 2.0, 500.0, 500.0, $details);

        $this->assertNull($this->resolver->resolve($this->method, $context));
    }
}
