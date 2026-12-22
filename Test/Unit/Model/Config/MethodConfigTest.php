<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Config;

use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\Config\MethodConfig;
use Krombox\SatShipping\Model\Config\Source\CalculationMode;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class MethodConfigTest extends TestCase
{
    private Config&MockObject $config;
    private MethodConfig $methodConfig;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->methodConfig = new MethodConfig($this->config, 'branch', 'Branch');
    }

    public function testIsEnabledDelegatesToConfig(): void
    {
        $this->config->expects($this->once())
            ->method('isSetFlag')
            ->with('branch_enabled', 2)
            ->willReturn(true);

        $this->assertTrue($this->methodConfig->isEnabled(2));
    }

    public function testGetTitleReturnsConfiguredValueOrDefault(): void
    {
        $this->config->method('getValue')
            ->willReturnMap([
                ['branch_title', 1, 'Custom Title'],
                ['branch_title', 2, ''],
                ['branch_title', null, null],
            ]);

        $this->assertSame('Custom Title', $this->methodConfig->getTitle(1));
        $this->assertSame('Branch', $this->methodConfig->getTitle(2));
        $this->assertSame('Branch', $this->methodConfig->getTitle());
    }

    public function testGetCalculationModeAndIsDynamic(): void
    {
        $this->config->method('getValue')
            ->willReturnMap([
                ['branch_calculation_mode', 1, CalculationMode::FIXED],
                ['branch_calculation_mode', 2, ''],
                ['branch_calculation_mode', 3, CalculationMode::DYNAMIC],
            ]);

        $this->assertSame(CalculationMode::FIXED, $this->methodConfig->getCalculationMode(1));
        $this->assertFalse($this->methodConfig->isDynamic(1));
        $this->assertSame(CalculationMode::DYNAMIC, $this->methodConfig->getCalculationMode(2));
        $this->assertTrue($this->methodConfig->isDynamic(2));
        $this->assertTrue($this->methodConfig->isDynamic(3));
    }

    public function testGetFixedPriceCastsValueToFloat(): void
    {
        $this->config->method('getValue')
            ->willReturnMap([
                ['branch_fixed_price', 1, '125.5'],
                ['branch_fixed_price', 2, null],
            ]);

        $this->assertSame(125.5, $this->methodConfig->getFixedPrice(1));
        $this->assertSame(0.0, $this->methodConfig->getFixedPrice(2));
    }

    public function testGetFreeShippingThresholdReturnsPositiveFloatOrNull(): void
    {
        $this->config->method('getValue')
            ->willReturnMap([
                ['branch_free_shipping_threshold', 1, '1500'],
                ['branch_free_shipping_threshold', 2, '0'],
                ['branch_free_shipping_threshold', 3, '-10'],
                ['branch_free_shipping_threshold', 4, ''],
                ['branch_free_shipping_threshold', 5, null],
            ]);

        $this->assertSame(1500.0, $this->methodConfig->getFreeShippingThreshold(1));
        $this->assertNull($this->methodConfig->getFreeShippingThreshold(2));
        $this->assertNull($this->methodConfig->getFreeShippingThreshold(3));
        $this->assertNull($this->methodConfig->getFreeShippingThreshold(4));
        $this->assertNull($this->methodConfig->getFreeShippingThreshold(5));
    }
}
