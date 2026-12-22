<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Converter;

use Krombox\SatShipping\Model\Converter\LengthConverter;
use Magento\Framework\Measure\Length;
use Magento\Shipping\Helper\Carrier as ShippingHelperCarrier;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class LengthConverterTest extends TestCase
{
    private ShippingHelperCarrier&MockObject $carrierHelper;
    private LoggerInterface&MockObject $logger;
    private LengthConverter $converter;

    protected function setUp(): void
    {
        $this->carrierHelper = $this->createMock(ShippingHelperCarrier::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->converter = new LengthConverter($this->carrierHelper, $this->logger);
    }

    /**
     * @dataProvider passthroughUnitsProvider
     */
    public function testReturnsValueUnchangedForCmOrEmpty(?string $unit): void
    {
        $this->carrierHelper->expects($this->never())->method('convertMeasureDimension');

        $this->assertSame(30.5, $this->converter->toCm(30.5, $unit));
    }

    /**
     * @return array<string, array{?string}>
     */
    public static function passthroughUnitsProvider(): array
    {
        return [
            'null' => [null],
            'empty' => [''],
            'centimeter' => [Length::CENTIMETER],
        ];
    }

    public function testConvertsInchesToCentimeters(): void
    {
        $this->carrierHelper->expects($this->once())
            ->method('convertMeasureDimension')
            ->with(10.0, Length::INCH, Length::CENTIMETER)
            ->willReturn(25.4);

        $this->assertSame(25.4, $this->converter->toCm(10.0, Length::INCH));
    }

    public function testThrowsForUnsupportedUnit(): void
    {
        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('Unsupported Magento dimension unit: "METER"');

        $this->converter->toCm(1.0, 'METER');
    }
}
