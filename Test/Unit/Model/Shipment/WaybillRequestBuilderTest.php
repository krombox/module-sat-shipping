<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Shipment;

use Krombox\SatShipping\Api\Data\Request\CargoUnitInterface;
use Krombox\SatShipping\Api\Data\Request\CargoUnitInterfaceFactory;
use Krombox\SatShipping\Api\Data\Request\WaybillRequestInterface;
use Krombox\SatShipping\Api\Data\Request\WaybillRequestInterfaceFactory;
use Krombox\SatShipping\Model\Api\Request\CargoUnit;
use Krombox\SatShipping\Model\Api\Request\Recipient;
use Krombox\SatShipping\Model\Api\Request\Sender;
use Krombox\SatShipping\Model\Api\Request\WaybillRequest;
use Krombox\SatShipping\Model\CargoType;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodInterface;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodPool;
use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\Converter\CurrencyConverter;
use Krombox\SatShipping\Model\Converter\LengthConverter;
use Krombox\SatShipping\Model\Converter\WeightConverter;
use Krombox\SatShipping\Model\Data\DimensionAttributes;
use Krombox\SatShipping\Model\Data\Dimensions;
use Krombox\SatShipping\Model\Data\DimensionsFactory;
use Krombox\SatShipping\Model\Data\ShippingDetails;
use Krombox\SatShipping\Model\PayerType;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Krombox\SatShipping\Model\Rate\SenderResolver;
use Krombox\SatShipping\Model\Resolver\DimensionResolver;
use Krombox\SatShipping\Model\Resolver\PayerTypeResolver;
use Krombox\SatShipping\Model\Resolver\ShippingDetailsResolver;
use Krombox\SatShipping\Model\Shipment\CounterpartyResolver;
use Krombox\SatShipping\Model\Shipment\WaybillRequestBuilder;
use Krombox\SatShipping\Model\Shipment\WaybillUnitResolver;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Address as OrderAddress;
use Magento\Sales\Model\Order\Item as OrderItem;
use Magento\Shipping\Model\Shipment\Request;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class WaybillRequestBuilderTest extends TestCase
{
    private Config&MockObject $config;
    private DeliveryMethodPool&MockObject $methodPool;
    private SenderResolver&MockObject $senderResolver;
    private ShippingDetailsResolver&MockObject $shippingDetailsResolver;
    private WeightConverter&MockObject $weightConverter;
    private LengthConverter&MockObject $lengthConverter;
    private CurrencyConverter&MockObject $currencyConverter;
    private CounterpartyResolver&MockObject $counterpartyResolver;
    private PayerTypeResolver&MockObject $payerTypeResolver;
    private WaybillRequestInterfaceFactory&MockObject $waybillRequestFactory;
    private CargoUnitInterfaceFactory&MockObject $cargoUnitFactory;
    private WaybillRequestBuilder $builder;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->methodPool = $this->createMock(DeliveryMethodPool::class);
        $this->senderResolver = $this->createMock(SenderResolver::class);
        $this->shippingDetailsResolver = $this->createMock(ShippingDetailsResolver::class);
        $this->weightConverter = $this->createMock(WeightConverter::class);
        $this->lengthConverter = $this->createMock(LengthConverter::class);
        $this->currencyConverter = $this->createMock(CurrencyConverter::class);
        $this->counterpartyResolver = $this->createMock(CounterpartyResolver::class);
        $this->payerTypeResolver = $this->createMock(PayerTypeResolver::class);
        $this->waybillRequestFactory = $this->createMock(WaybillRequestInterfaceFactory::class);
        $this->cargoUnitFactory = $this->createMock(CargoUnitInterfaceFactory::class);

        $this->cargoUnitFactory->method('create')->willReturnCallback(
            static fn (array $args): CargoUnitInterface => new CargoUnit(
                weight: $args['weight'],
                declaredCost: $args['declaredCost'],
                cargoType: $args['cargoType'],
                description: $args['description'] ?? null,
                length: $args['length'] ?? null,
                width: $args['width'] ?? null,
                height: $args['height'] ?? null
            )
        );
        $this->waybillRequestFactory->method('create')->willReturnCallback(
            static fn (array $args): WaybillRequestInterface => new WaybillRequest(
                sender: $args['sender'],
                recipient: $args['recipient'],
                units: $args['units'],
                externalId: $args['externalId'],
                payerType: $args['payerType'],
                paymentMethod: $args['paymentMethod']
            )
        );

        $dimensionsFactory = $this->createMock(DimensionsFactory::class);
        $dimensionsFactory->method('create')->willReturnCallback(
            static fn (array $args): Dimensions => new Dimensions(
                length: $args['length'],
                width: $args['width'],
                height: $args['height']
            )
        );

        $unitResolver = new WaybillUnitResolver(
            $this->config,
            $this->weightConverter,
            $this->lengthConverter,
            $this->currencyConverter,
            $this->cargoUnitFactory,
            new DimensionResolver($dimensionsFactory),
            $dimensionsFactory,
            $this->createMock(LoggerInterface::class)
        );

        $this->builder = new WaybillRequestBuilder(
            $this->config,
            $this->methodPool,
            $this->senderResolver,
            $this->shippingDetailsResolver,
            $this->counterpartyResolver,
            $this->payerTypeResolver,
            $this->waybillRequestFactory,
            $unitResolver
        );
    }

    public function testBuildsWaybillRequestWithPackageParamsAndSnapshottedPayerType(): void
    {
        $request = new Request([
            'package_params' => new DataObject([
                'customs_value' => 250.0,
                'dimension_units' => 'INCH',
                'length' => 10,
                'width' => 5,
                'height' => 2,
            ]),
            'package_weight' => 4.0,
            'packaging_type' => CargoType::DOCUMENTS->value,
            'shipping_method' => 'branch',
            'recipient_contact_person_name' => '  John Doe  ',
            'recipient_contact_phone_number' => ' +380501234567 ',
            'package_id' => '2',
        ]);

        $order = $this->createMock(Order::class);
        $order->method('getIncrementId')->willReturn('000000100');
        $order->method('getOrderCurrencyCode')->willReturn('UAH');

        $shippingAddress = $this->createMock(OrderAddress::class);
        $shippingAddress->method('getData')
            ->with(CustomAttributeList::ATTRIBUTE_SATSHIPPING_PAYER_TYPE)
            ->willReturn(PayerType::SENDER->value);

        $this->weightConverter->expects($this->once())->method('toKg')->with(4.0, 1)->willReturn(1.81);
        $this->currencyConverter->expects($this->once())->method('toUah')->with(250.0, 1, 'UAH')->willReturn(250.0);
        $this->lengthConverter->expects($this->exactly(3))
            ->method('toCm')
            ->willReturnMap([
                [10.0, 'INCH', 25.4],
                [5.0, 'INCH', 12.7],
                [2.0, 'INCH', 5.08],
            ]);
        $this->config->expects($this->never())->method('getCargoType');
        $this->config->method('getCargoDescription')->with(1)->willReturn('Merchandise');
        $this->config->method('getPaymentMethod')->with(1)->willReturn('NonCash');

        $details = new ShippingDetails(cityRef: 'city-1', branchRef: 'branch-1', doorAddress: 'Door 1');
        $this->shippingDetailsResolver->method('resolveFromAddress')->with($shippingAddress)->willReturn($details);

        $sender = new Sender(city: 'sender-city', fromDoors: false, branchRef: 'sender-branch');
        $this->senderResolver->method('resolveForWaybill')->with(1)->willReturn($sender);

        $previewRecipient = new Recipient(deliveryToDoors: false, branchRef: 'branch-1');
        $finalRecipient = new Recipient(
            deliveryToDoors: false,
            branchRef: 'branch-1',
            ref: 'cp-ref-1',
            phone: '+380501234567'
        );

        $method = $this->createMock(DeliveryMethodInterface::class);
        $method->expects($this->exactly(2))
            ->method('resolveWaybillRecipient')
            ->willReturnCallback(
                static fn (?ShippingDetails $d, ?string $ref = null, ?string $phone = null): Recipient =>
                    $ref === 'cp-ref-1' && $phone === '+380501234567' ? $finalRecipient : $previewRecipient
            );
        $this->methodPool->method('get')->with('branch')->willReturn($method);

        $this->counterpartyResolver->expects($this->once())
            ->method('resolve')
            ->with('John Doe', '+380501234567', 'city-1', 'Door 1', 1)
            ->willReturn('cp-ref-1');

        $this->payerTypeResolver->expects($this->never())->method('resolve');

        $waybillRequest = $this->builder->build($request, $order, $shippingAddress, 1);

        $this->assertSame($sender, $waybillRequest->getSender());
        $this->assertSame($finalRecipient, $waybillRequest->getRecipient());
        $this->assertSame('000000100-2', $waybillRequest->getExternalId());
        $this->assertSame(PayerType::SENDER->value, $waybillRequest->getPayerType());
        $this->assertSame('NonCash', $waybillRequest->getPaymentMethod());

        $units = $waybillRequest->getUnits();
        $this->assertCount(1, $units);
        $this->assertSame(1.81, $units[0]->getWeight());
        $this->assertSame(250.0, $units[0]->getDeclaredCost());
        $this->assertSame(CargoType::DOCUMENTS->value, $units[0]->getCargoType());
        $this->assertSame('Merchandise', $units[0]->getDescription());
        $this->assertSame(25.4, $units[0]->getLength());
        $this->assertSame(12.7, $units[0]->getWidth());
        $this->assertSame(5.08, $units[0]->getHeight());
    }

    public function testFallsBackToOrderAndAddressDefaultsWhenOptionalFieldsMissing(): void
    {
        $request = new Request([
            'package_weight' => 2.0,
            'packaging_type' => 'unknown-type',
            'shipping_method' => 'doors',
            'recipient_contact_person_name' => '   ',
            'recipient_contact_phone_number' => '',
            'package_id' => '1',
        ]);

        $order = $this->createMock(Order::class);
        $order->method('getBaseSubtotal')->willReturn(500.0);
        $order->method('getBaseDiscountAmount')->willReturn(-50.0);
        $order->method('getIncrementId')->willReturn('000000101');

        $shippingAddress = $this->createMock(OrderAddress::class);
        $shippingAddress->method('getFirstname')->willReturn('Olena');
        $shippingAddress->method('getLastname')->willReturn('Koval');
        $shippingAddress->method('getTelephone')->willReturn(' +380671112233 ');
        $shippingAddress->method('getData')
            ->with(CustomAttributeList::ATTRIBUTE_SATSHIPPING_PAYER_TYPE)
            ->willReturn('invalid-payer');

        $this->weightConverter->method('toKg')->with(2.0, null)->willReturn(2.0);
        $this->currencyConverter->method('toUah')->with(500.0, null)->willReturn(500.0);
        $this->lengthConverter->expects($this->never())->method('toCm');
        $this->config->expects($this->once())->method('getCargoType')->with(null)->willReturn(CargoType::PARCEL->value);
        $this->config->method('getCargoDescription')->with(null)->willReturn('');
        $this->config->method('getPaymentMethod')->with(null)->willReturn('Cash');

        $this->shippingDetailsResolver->method('resolveFromAddress')->willReturn(null);
        $this->senderResolver->method('resolveForWaybill')->with(null)->willReturn(
            new Sender(city: 'sender-city', fromDoors: true, address: 'Warehouse 1')
        );

        $recipient = new Recipient(deliveryToDoors: true);
        $method = $this->createMock(DeliveryMethodInterface::class);
        $method->expects($this->exactly(2))->method('resolveWaybillRecipient')->willReturn($recipient);
        $this->methodPool->method('get')->with('doors')->willReturn($method);

        $this->counterpartyResolver->expects($this->once())
            ->method('resolve')
            ->with('Olena Koval', '+380671112233', '', null, null)
            ->willReturn('cp-ref-2');

        $this->payerTypeResolver->expects($this->once())
            ->method('resolve')
            ->with($method, 450.0, null)
            ->willReturn(PayerType::RECIPIENT);

        $waybillRequest = $this->builder->build($request, $order, $shippingAddress, null);

        $this->assertSame(PayerType::RECIPIENT->value, $waybillRequest->getPayerType());
        $this->assertSame('Cash', $waybillRequest->getPaymentMethod());
        $this->assertSame(CargoType::PARCEL->value, $waybillRequest->getUnits()[0]->getCargoType());
    }

    public function testValidatesRecipientBeforeCallingCounterpartyResolver(): void
    {
        $request = new Request([
            'package_weight' => 1.0,
            'shipping_method' => 'branch',
        ]);

        $order = $this->createMock(Order::class);
        $order->method('getBaseSubtotal')->willReturn(100.0);
        $shippingAddress = $this->createMock(OrderAddress::class);

        $this->weightConverter->method('toKg')->willReturn(1.0);
        $this->currencyConverter->method('toUah')->willReturn(100.0);
        $this->config->method('getCargoType')->willReturn(CargoType::PARCEL->value);
        $this->config->method('getCargoDescription')->willReturn('');
        $this->shippingDetailsResolver->method('resolveFromAddress')->willReturn(null);
        $this->senderResolver->method('resolveForWaybill')->willReturn(
            new Sender(city: 'sender-city', fromDoors: false)
        );

        $method = $this->createMock(DeliveryMethodInterface::class);
        $method->expects($this->once())
            ->method('resolveWaybillRecipient')
            ->with(null)
            ->willThrowException(new LocalizedException(__('Branch is required.')));
        $this->methodPool->method('get')->with('branch')->willReturn($method);

        $this->counterpartyResolver->expects($this->never())->method('resolve');
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Branch is required.');

        $this->builder->build($request, $order, $shippingAddress, 1);
    }

    public function testFallsBackToChildProductDimensionsWhenPopupDimensionsEmpty(): void
    {
        $request = new Request([
            'package_weight' => 2.0,
            'shipping_method' => 'branch',
            'package_id' => 1,
        ]);

        $parentItem = $this->createMock(OrderItem::class);
        $parentItem->method('getProduct')->willReturn(new DataObject());

        $childProduct = new DataObject([
            'dim_l' => '40',
            'dim_w' => '30',
            'dim_h' => '20',
        ]);
        $childItem = $this->createMock(OrderItem::class);
        $childItem->method('getChildrenItems')->willReturn([]);
        $childItem->method('getProduct')->willReturn($childProduct);
        $parentItem->method('getChildrenItems')->willReturn([$childItem]);

        $order = $this->createMock(Order::class);
        $order->method('getBaseSubtotal')->willReturn(500.0);
        $order->method('getIncrementId')->willReturn('000000110');
        $order->method('getAllItems')->willReturn([$parentItem, $childItem]);

        $shippingAddress = $this->createMock(OrderAddress::class);
        $shippingAddress->method('getFirstname')->willReturn('Olena');
        $shippingAddress->method('getLastname')->willReturn('Koval');
        $shippingAddress->method('getTelephone')->willReturn('+380671112233');
        $shippingAddress->method('getData')
            ->with(CustomAttributeList::ATTRIBUTE_SATSHIPPING_PAYER_TYPE)
            ->willReturn(PayerType::SENDER->value);

        $this->weightConverter->method('toKg')->willReturn(2.0);
        $this->currencyConverter->method('toUah')->willReturn(500.0);
        $this->config->method('getCargoType')->willReturn(CargoType::PARCEL->value);
        $this->config->method('getCargoDescription')->willReturn('');
        $this->config->method('getPaymentMethod')->willReturn('Cash');
        $this->config->method('getDimensionAttributes')->willReturn(
            new DimensionAttributes('dim_l', 'dim_w', 'dim_h')
        );

        $this->shippingDetailsResolver->method('resolveFromAddress')->willReturn(null);
        $this->senderResolver->method('resolveForWaybill')->willReturn(
            new Sender(city: 'sender-city', fromDoors: false)
        );

        $method = $this->createMock(DeliveryMethodInterface::class);
        $method->method('resolveWaybillRecipient')->willReturn(new Recipient(deliveryToDoors: false));
        $this->methodPool->method('get')->willReturn($method);
        $this->counterpartyResolver->method('resolve')->willReturn('cp-ref-3');

        $waybillRequest = $this->builder->build($request, $order, $shippingAddress, 1);
        $unit = $waybillRequest->getUnits()[0];

        $this->assertSame(40.0, $unit->getLength());
        $this->assertSame(30.0, $unit->getWidth());
        $this->assertSame(20.0, $unit->getHeight());
    }
}
