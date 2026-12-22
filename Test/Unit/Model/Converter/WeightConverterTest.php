<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Converter;

use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\Converter\WeightConverter;
use Magento\Directory\Helper\Data as DirectoryHelper;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Measure\Weight;
use Magento\Shipping\Helper\Carrier as ShippingHelperCarrier;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class WeightConverterTest extends TestCase
{
    private ScopeConfigInterface&MockObject $scopeConfig;
    private ShippingHelperCarrier&MockObject $carrierHelper;
    private Config&MockObject $config;
    private LoggerInterface&MockObject $logger;
    private WeightConverter $converter;

    protected function setUp(): void
    {
        $this->scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $this->carrierHelper = $this->createMock(ShippingHelperCarrier::class);
        $this->config = $this->createMock(Config::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->converter = new WeightConverter(
            $this->scopeConfig,
            $this->carrierHelper,
            $this->config,
            $this->logger
        );
    }

    public function testReturnsConfiguredDefaultWeightWhenNonPositive(): void
    {
        $this->config->expects($this->once())
            ->method('getDefaultWeight')
            ->with(2)
            ->willReturn(1.5);
        $this->carrierHelper->expects($this->never())->method('convertMeasureWeight');

        $this->assertSame(1.5, $this->converter->toKg(0.0, 2));
    }

    public function testConvertsLbsToKg(): void
    {
        $this->scopeConfig->expects($this->once())
            ->method('getValue')
            ->with(DirectoryHelper::XML_PATH_WEIGHT_UNIT, ScopeInterface::SCOPE_STORE, 1)
            ->willReturn('lbs');

        $this->carrierHelper->expects($this->once())
            ->method('convertMeasureWeight')
            ->with(10.0, Weight::LBS, Weight::KILOGRAM)
            ->willReturn(4.5359);

        $this->assertSame(4.5359, $this->converter->toKg(10.0, 1));
    }
}
