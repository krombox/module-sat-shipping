<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Checkout;

use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Krombox\SatShipping\Model\Checkout\ShippingInformationDataFactory;
use Krombox\SatShipping\Model\Checkout\ShippingInformationExtractor;
use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Quote\Api\Data\AddressExtensionInterface;
use Magento\Quote\Api\Data\AddressInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ShippingInformationExtractorTest extends TestCase
{
    private ShippingInformationDataFactory&MockObject $dataFactory;
    private ShippingInformationExtractor $extractor;

    protected function setUp(): void
    {
        $this->dataFactory = $this->createMock(ShippingInformationDataFactory::class);
        $this->extractor = new ShippingInformationExtractor($this->dataFactory);
    }

    public function testExtractNormalizesTrimmedValues(): void
    {
        $extensionAttributes = $this->createMock(AddressExtensionInterface::class);
        $extensionAttributes->method('getSatshippingCityRef')->willReturn(' city-1 ');
        $extensionAttributes->method('getSatshippingBranchRef')->willReturn("\tbranch-1\n");
        $extensionAttributes->method('getSatshippingDoorAddress')->willReturn('  Main St 1  ');

        $address = $this->createMock(AddressInterface::class);
        $address->method('getExtensionAttributes')->willReturn($extensionAttributes);

        $shippingInfo = $this->createMock(ShippingInformationInterface::class);
        $shippingInfo->method('getShippingMethodCode')->willReturn(' branch ');
        $shippingInfo->method('getShippingAddress')->willReturn($address);

        $expected = new ShippingInformationData('branch', 'city-1', 'branch-1', 'Main St 1');
        $this->dataFactory->expects($this->once())
            ->method('create')
            ->with([
                'methodCode' => 'branch',
                'cityRef' => 'city-1',
                'branchRef' => 'branch-1',
                'doorAddress' => 'Main St 1',
            ])
            ->willReturn($expected);

        $this->assertSame($expected, $this->extractor->extract($shippingInfo));
    }

    public function testExtractReturnsEmptyStringsWhenShippingAddressIsNull(): void
    {
        $shippingInfo = $this->createMock(ShippingInformationInterface::class);
        $shippingInfo->method('getShippingMethodCode')->willReturn(null);
        $shippingInfo->method('getShippingAddress')->willReturn(null);

        $expected = new ShippingInformationData('', '', '', '');
        $this->dataFactory->expects($this->once())
            ->method('create')
            ->with([
                'methodCode' => '',
                'cityRef' => '',
                'branchRef' => '',
                'doorAddress' => '',
            ])
            ->willReturn($expected);

        $this->assertSame($expected, $this->extractor->extract($shippingInfo));
    }

    public function testExtractReturnsEmptyStringsWhenExtensionAttributesAreNull(): void
    {
        $address = $this->createMock(AddressInterface::class);
        $address->method('getExtensionAttributes')->willReturn(null);

        $shippingInfo = $this->createMock(ShippingInformationInterface::class);
        $shippingInfo->method('getShippingMethodCode')->willReturn('doors');
        $shippingInfo->method('getShippingAddress')->willReturn($address);

        $expected = new ShippingInformationData('doors', '', '', '');
        $this->dataFactory->expects($this->once())
            ->method('create')
            ->with([
                'methodCode' => 'doors',
                'cityRef' => '',
                'branchRef' => '',
                'doorAddress' => '',
            ])
            ->willReturn($expected);

        $this->assertSame($expected, $this->extractor->extract($shippingInfo));
    }
}
