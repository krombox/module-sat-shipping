<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Shipment;

use Krombox\SatShipping\Api\ClientInterface;
use Krombox\SatShipping\Api\Data\Request\WaybillRequestInterface;
use Krombox\SatShipping\Model\Api\Response\WaybillResponse;
use Krombox\SatShipping\Model\Label\LabelProvider;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Krombox\SatShipping\Model\Shipment\WaybillCreator;
use Krombox\SatShipping\Model\Shipment\WaybillRequestBuilder;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Address as OrderAddress;
use Magento\Sales\Model\Order\Shipment;
use Magento\Shipping\Model\Shipment\Request;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class WaybillCreatorTest extends TestCase
{
    private ClientInterface&MockObject $client;
    private WaybillRequestBuilder&MockObject $requestBuilder;
    private LabelProvider&MockObject $labelProvider;
    private LoggerInterface&MockObject $logger;
    private WaybillCreator $creator;

    protected function setUp(): void
    {
        $this->client = $this->createMock(ClientInterface::class);
        $this->requestBuilder = $this->createMock(WaybillRequestBuilder::class);
        $this->labelProvider = $this->createMock(LabelProvider::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->creator = new WaybillCreator(
            $this->client,
            $this->requestBuilder,
            $this->labelProvider,
            $this->logger
        );
    }

    public function testCreatesWaybillAndReturnsTrackingNumberAndLabel(): void
    {
        $shippingAddress = $this->createMock(OrderAddress::class);
        $order = $this->createMock(Order::class);
        $order->method('getShippingAddress')->willReturn($shippingAddress);

        $shipment = $this->createMock(Shipment::class);
        $shipment->method('getOrder')->willReturn($order);

        $request = new Request([
            'order_shipment' => $shipment,
            'store_id' => '2',
            'package_id' => '1',
        ]);

        $waybillRequest = $this->createMock(WaybillRequestInterface::class);
        $this->requestBuilder->expects($this->once())
            ->method('build')
            ->with($request, $order, $shippingAddress, 2)
            ->willReturn($waybillRequest);

        $this->client->expects($this->once())
            ->method('createWaybill')
            ->with($waybillRequest, 2)
            ->willReturn(new WaybillResponse(['number' => 'SAT-000123', 'ref' => 'wb-ref-1']));

        $this->labelProvider->expects($this->once())
            ->method('get')
            ->with('wb-ref-1', 2)
            ->willReturn('%PDF-binary');

        $this->logger->expects($this->never())->method('error');

        $result = $this->creator->create($request);

        $this->assertSame('SAT-000123', $result->getTrackingNumber());
        $this->assertSame('%PDF-binary', $result->getShippingLabelContent());
        $this->assertNull($result->getErrors());
    }

    public function testReturnsErrorWhenOrderOrShippingAddressIsMissing(): void
    {
        $request = new Request(['package_id' => '7']);

        $this->requestBuilder->expects($this->never())->method('build');
        $this->logger->expects($this->once())
            ->method('error')
            ->with(
                'SAT Shipping waybill creation failed: Order shipping address is missing.',
                [
                    'order_increment_id' => null,
                    'shipping_method' => null,
                    'package_id' => '7',
                    'city_ref' => null,
                    'branch_ref' => null,
                ]
            );

        $result = $this->creator->create($request);

        $this->assertSame(['Order shipping address is missing.'], $result->getErrors());
        $this->assertNull($result->getTrackingNumber());
    }

    public function testReturnsErrorWhenTrackingNumberIsEmptyAndLogsContext(): void
    {
        $shippingAddress = $this->createMock(OrderAddress::class);
        $shippingAddress->method('getData')->willReturnCallback(
            static fn (?string $key = null): mixed => match ($key) {
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF => 'city-ref-1',
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF => 'branch-ref-1',
                default => null,
            }
        );

        $order = $this->createMock(Order::class);
        $order->method('getShippingAddress')->willReturn($shippingAddress);
        $order->method('getIncrementId')->willReturn('000000042');
        $order->method('getShippingMethod')->willReturn('satshipping_branch');

        $shipment = $this->createMock(Shipment::class);
        $shipment->method('getOrder')->willReturn($order);

        $request = new Request([
            'order_shipment' => $shipment,
            'package_id' => '1',
        ]);

        $waybillRequest = $this->createMock(WaybillRequestInterface::class);
        $this->requestBuilder->expects($this->once())
            ->method('build')
            ->with($request, $order, $shippingAddress, null)
            ->willReturn($waybillRequest);

        $this->client->method('createWaybill')
            ->with($waybillRequest, null)
            ->willReturn(new WaybillResponse(['number' => '', 'ref' => 'wb-ref-1']));

        $this->labelProvider->expects($this->never())->method('get');
        $this->logger->expects($this->once())
            ->method('error')
            ->with(
                'SAT Shipping waybill creation failed: SAT API did not return a tracking number.',
                [
                    'order_increment_id' => '000000042',
                    'shipping_method' => 'satshipping_branch',
                    'package_id' => '1',
                    'city_ref' => 'city-ref-1',
                    'branch_ref' => 'branch-ref-1',
                ]
            );

        $result = $this->creator->create($request);

        $this->assertSame(['SAT API did not return a tracking number.'], $result->getErrors());
        $this->assertNull($result->getShippingLabelContent());
    }

    public function testCatchesLabelProviderExceptionAndSetsErrors(): void
    {
        $shippingAddress = $this->createMock(OrderAddress::class);
        $order = $this->createMock(Order::class);
        $order->method('getShippingAddress')->willReturn($shippingAddress);

        $shipment = $this->createMock(Shipment::class);
        $shipment->method('getOrder')->willReturn($order);

        $request = new Request(['order_shipment' => $shipment, 'store_id' => 1]);

        $this->requestBuilder->method('build')
            ->willReturn($this->createMock(WaybillRequestInterface::class));
        $this->client->method('createWaybill')
            ->willReturn(new WaybillResponse(['number' => 'SAT-999', 'ref' => 'wb-ref']));
        $this->labelProvider->method('get')
            ->willThrowException(new LocalizedException(__('Label unavailable')));

        $this->logger->expects($this->once())->method('error');

        $result = $this->creator->create($request);

        $this->assertSame(['Label unavailable'], $result->getErrors());
        $this->assertNull($result->getTrackingNumber());
    }
}
