<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Resolver;

use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodInterface;
use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\Config\MethodConfig;
use Krombox\SatShipping\Model\PayerType;
use Krombox\SatShipping\Model\Resolver\PayerTypeResolver;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class PayerTypeResolverTest extends TestCase
{
    private Config&MockObject $config;
    private DeliveryMethodInterface&MockObject $method;
    private MethodConfig&MockObject $methodConfig;
    private PayerTypeResolver $resolver;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->method = $this->createMock(DeliveryMethodInterface::class);
        $this->methodConfig = $this->createMock(MethodConfig::class);
        $this->method->method('getConfig')->willReturn($this->methodConfig);

        $this->resolver = new PayerTypeResolver($this->config);
    }

    public function testResolveReturnsSenderWhenSubtotalMeetsThreshold(): void
    {
        $this->methodConfig->method('getFreeShippingThreshold')->with(1)->willReturn(500.0);
        $this->config->expects($this->never())->method('getPayerType');

        $this->assertSame(PayerType::SENDER, $this->resolver->resolve($this->method, 500.0, 1));
    }

    public function testResolveReturnsConfiguredPayerTypeWhenBelowThreshold(): void
    {
        $this->methodConfig->method('getFreeShippingThreshold')->with(1)->willReturn(500.0);
        $this->config->expects($this->once())
            ->method('getPayerType')
            ->with(1)
            ->willReturn(PayerType::RECIPIENT);

        $this->assertSame(PayerType::RECIPIENT, $this->resolver->resolve($this->method, 499.99, 1));
    }

    public function testResolveReturnsConfiguredPayerTypeWhenThresholdIsNull(): void
    {
        $this->methodConfig->method('getFreeShippingThreshold')->with(null)->willReturn(null);
        $this->config->expects($this->once())
            ->method('getPayerType')
            ->with(null)
            ->willReturn(PayerType::RECIPIENT);

        $this->assertSame(PayerType::RECIPIENT, $this->resolver->resolve($this->method, 1000.0));
    }
}
