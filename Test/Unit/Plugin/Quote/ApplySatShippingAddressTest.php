<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Plugin\Quote;

use Krombox\SatShipping\Model\Checkout\ShippingInformationProcessor;
use Krombox\SatShipping\Plugin\Quote\ApplySatShippingAddress;
use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Checkout\Api\ShippingInformationManagementInterface;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ApplySatShippingAddressTest extends TestCase
{
    private ShippingInformationProcessor&MockObject $processor;
    private ApplySatShippingAddress $plugin;

    protected function setUp(): void
    {
        $this->processor = $this->createMock(ShippingInformationProcessor::class);
        $this->plugin = new ApplySatShippingAddress($this->processor);
    }

    public function testBeforeSaveAddressInformationDelegatesWithIntCartId(): void
    {
        $subject = $this->createMock(ShippingInformationManagementInterface::class);
        $shippingInfo = $this->createMock(ShippingInformationInterface::class);

        $this->processor->expects($this->once())->method('process')->with(42, $shippingInfo);

        $this->plugin->beforeSaveAddressInformation($subject, 42, $shippingInfo);
    }

    public function testBeforeSaveAddressInformationCastsStringCartIdToInt(): void
    {
        $subject = $this->createMock(ShippingInformationManagementInterface::class);
        $shippingInfo = $this->createMock(ShippingInformationInterface::class);

        $this->processor->expects($this->once())->method('process')->with(42, $shippingInfo);

        $this->plugin->beforeSaveAddressInformation($subject, '42', $shippingInfo);
    }

    public function testBeforeSaveAddressInformationPropagatesLocalizedException(): void
    {
        $subject = $this->createMock(ShippingInformationManagementInterface::class);
        $shippingInfo = $this->createMock(ShippingInformationInterface::class);
        $exception = new LocalizedException(__('Invalid SAT shipping data.'));

        $this->processor->method('process')->willThrowException($exception);

        $this->expectExceptionObject($exception);

        $this->plugin->beforeSaveAddressInformation($subject, 42, $shippingInfo);
    }
}
