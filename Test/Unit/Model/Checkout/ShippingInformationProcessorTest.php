<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Checkout;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodInterface;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodPool;
use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Checkout\Handler\MethodHandlerInterface;
use Krombox\SatShipping\Model\Checkout\Handler\MethodHandlerPool;
use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Krombox\SatShipping\Model\Checkout\ShippingInformationExtractor;
use Krombox\SatShipping\Model\Checkout\ShippingInformationProcessor;
use Krombox\SatShipping\Model\PayerType;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Krombox\SatShipping\Model\Quote\AddressUpdater;
use Krombox\SatShipping\Model\Resolver\PayerTypeResolver;
use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address as QuoteAddress;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ShippingInformationProcessorTest extends TestCase
{
    private CartRepositoryInterface&MockObject $cartRepository;
    private ShippingInformationExtractor&MockObject $extractor;
    private MethodHandlerInterface&MockObject $branchHandler;
    private AddressUpdater&MockObject $addressUpdater;
    private DeliveryMethodInterface&MockObject $branchMethod;
    private PayerTypeResolver&MockObject $payerTypeResolver;
    private ShippingInformationProcessor $processor;

    protected function setUp(): void
    {
        $this->cartRepository = $this->createMock(CartRepositoryInterface::class);
        $this->extractor = $this->createMock(ShippingInformationExtractor::class);
        $this->branchHandler = $this->createMock(MethodHandlerInterface::class);
        $this->addressUpdater = $this->createMock(AddressUpdater::class);
        $this->branchMethod = $this->createMock(DeliveryMethodInterface::class);
        $this->payerTypeResolver = $this->createMock(PayerTypeResolver::class);

        $this->processor = new ShippingInformationProcessor(
            $this->cartRepository,
            $this->extractor,
            new MethodHandlerPool([SatShipping::METHOD_BRANCH => $this->branchHandler]),
            $this->addressUpdater,
            new DeliveryMethodPool([SatShipping::METHOD_BRANCH => $this->branchMethod]),
            $this->payerTypeResolver
        );
    }

    public function testProcessResetsAddressForNonSatCarrier(): void
    {
        $quoteAddress = $this->createMock(QuoteAddress::class);
        $quote = $this->createQuote($quoteAddress, 100.0, 1);
        $this->cartRepository->expects($this->once())->method('getActive')->with(42)->willReturn($quote);

        $shippingInfo = $this->createMock(ShippingInformationInterface::class);
        $shippingInfo->method('getShippingCarrierCode')->willReturn('flatrate');

        $this->addressUpdater->expects($this->once())->method('reset')->with($quoteAddress);
        $this->addressUpdater->expects($this->never())->method('update');
        $this->extractor->expects($this->never())->method('extract');
        $this->branchHandler->expects($this->never())->method('handle');
        $this->payerTypeResolver->expects($this->never())->method('resolve');

        $this->processor->process(42, $shippingInfo);
    }

    public function testProcessUpdatesAddressAndSnapshotsPayerType(): void
    {
        $quoteAddress = $this->createMock(QuoteAddress::class);
        $quote = $this->createQuote($quoteAddress, 250.5, 2);
        $this->cartRepository->expects($this->once())->method('getActive')->with(42)->willReturn($quote);

        $shippingAddress = $this->createMock(QuoteAddress::class);
        $shippingInfo = $this->createMock(ShippingInformationInterface::class);
        $shippingInfo->method('getShippingCarrierCode')->willReturn(SatShipping::CARRIER_CODE);
        $shippingInfo->method('getShippingAddress')->willReturn($shippingAddress);

        $data = new ShippingInformationData(SatShipping::METHOD_BRANCH, 'city-1', 'branch-1', '');
        $details = $this->createMock(ShippingDetailsInterface::class);

        $this->extractor->expects($this->once())->method('extract')->with($shippingInfo)->willReturn($data);
        $this->branchHandler->expects($this->once())->method('handle')->with($data)->willReturn($details);
        $this->addressUpdater->expects($this->never())->method('reset');
        $this->addressUpdater->expects($this->once())->method('update')->with($shippingAddress, $details);
        $this->payerTypeResolver->expects($this->once())
            ->method('resolve')
            ->with($this->branchMethod, 250.5, 2)
            ->willReturn(PayerType::SENDER);
        $shippingAddress->expects($this->once())
            ->method('setData')
            ->with(CustomAttributeList::ATTRIBUTE_SATSHIPPING_PAYER_TYPE, PayerType::SENDER->value);

        $this->processor->process(42, $shippingInfo);
    }

    public function testProcessThrowsForUnsupportedMethod(): void
    {
        $quote = $this->createQuote($this->createMock(QuoteAddress::class), 100.0, 1);
        $this->cartRepository->method('getActive')->with(42)->willReturn($quote);

        $shippingInfo = $this->createMock(ShippingInformationInterface::class);
        $shippingInfo->method('getShippingCarrierCode')->willReturn(SatShipping::CARRIER_CODE);

        $this->extractor->method('extract')
            ->willReturn(new ShippingInformationData('unknown', 'city-1', '', ''));
        $this->addressUpdater->expects($this->never())->method('update');
        $this->payerTypeResolver->expects($this->never())->method('resolve');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Unsupported SAT Shipping method "unknown".');

        $this->processor->process(42, $shippingInfo);
    }

    private function createQuote(QuoteAddress $shippingAddress, float $subtotal, int $storeId): Quote&MockObject
    {
        $quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getData', 'getStoreId', 'getShippingAddress'])
            ->getMock();
        $quote->method('getData')->willReturnMap([
            ['base_subtotal_with_discount', null, $subtotal],
        ]);
        $quote->method('getStoreId')->willReturn($storeId);
        $quote->method('getShippingAddress')->willReturn($shippingAddress);

        return $quote;
    }
}
