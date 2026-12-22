<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Shipment;

use Krombox\SatShipping\Api\Data\Request\CargoUnitInterface;
use Krombox\SatShipping\Api\Data\Request\CargoUnitInterfaceFactory;
use Krombox\SatShipping\Model\Api\Request\CargoUnit;
use Krombox\SatShipping\Model\CargoType;
use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\Converter\CurrencyConverter;
use Krombox\SatShipping\Model\Converter\LengthConverter;
use Krombox\SatShipping\Model\Converter\WeightConverter;
use Krombox\SatShipping\Model\Data\DimensionAttributes;
use Krombox\SatShipping\Model\Data\Dimensions;
use Krombox\SatShipping\Model\Data\DimensionsFactory;
use Krombox\SatShipping\Model\Rate\CargoUnitResolver;
use Krombox\SatShipping\Model\Resolver\DimensionResolver;
use Krombox\SatShipping\Model\Shipment\WaybillUnitResolver;
use Magento\Framework\DataObject;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item as OrderItem;
use Magento\Shipping\Model\Shipment\Request;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class WaybillUnitResolverTest extends TestCase
{
    private Config&MockObject $config;
    private WeightConverter&MockObject $weightConverter;
    private LengthConverter&MockObject $lengthConverter;
    private CurrencyConverter&MockObject $currencyConverter;
    private CargoUnitInterfaceFactory&MockObject $cargoUnitFactory;
    private LoggerInterface&MockObject $logger;
    private WaybillUnitResolver $resolver;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->weightConverter = $this->createMock(WeightConverter::class);
        $this->lengthConverter = $this->createMock(LengthConverter::class);
        $this->currencyConverter = $this->createMock(CurrencyConverter::class);
        $this->cargoUnitFactory = $this->createMock(CargoUnitInterfaceFactory::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->config->method('getCargoDescription')->willReturn('desc-ref');
        $this->weightConverter->method('toKg')->willReturnCallback(
            static fn (float $weight): float => $weight > 0 ? $weight : 1.0
        );
        $this->currencyConverter->method('toUah')->willReturnCallback(
            static fn (float $amount): float => $amount
        );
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

        $dimensionsFactory = $this->createMock(DimensionsFactory::class);
        $dimensionsFactory->method('create')->willReturnCallback(
            static fn (array $args): Dimensions => new Dimensions(
                length: $args['length'],
                width: $args['width'],
                height: $args['height']
            )
        );

        $this->resolver = new WaybillUnitResolver(
            $this->config,
            $this->weightConverter,
            $this->lengthConverter,
            $this->currencyConverter,
            $this->cargoUnitFactory,
            new DimensionResolver($dimensionsFactory),
            $dimensionsFactory,
            $this->logger
        );
    }

    public function testReturnsSingleBoxUnitWhenPopupDimensionsProvided(): void
    {
        $this->lengthConverter->method('toCm')->willReturnCallback(
            static fn (float $value): float => $value
        );

        $request = new Request([
            'package_weight' => 19.1,
            'package_params' => new DataObject([
                'customs_value' => 38300.0,
                'dimension_units' => 'CENTIMETER',
                'length' => '110',
                'width' => '40',
                'height' => '35',
            ]),
        ]);

        $order = $this->createMock(Order::class);
        $order->method('getOrderCurrencyCode')->willReturn('UAH');

        $units = $this->resolver->resolve($request, $order, CargoType::PARCEL->value, 1);

        $this->assertCount(1, $units);
        $this->assertSame(19.1, $units[0]->getWeight());
        $this->assertSame(38300.0, $units[0]->getDeclaredCost());
        $this->assertSame(110.0, $units[0]->getLength());
        $this->assertSame(40.0, $units[0]->getWidth());
        $this->assertSame(35.0, $units[0]->getHeight());
    }

    public function testBuildsPerPieceForDimensionedAndAggregatesWeightOnlyItems(): void
    {
        $this->config->method('getDimensionAttributes')->willReturn(
            new DimensionAttributes('dim_l', 'dim_w', 'dim_h')
        );

        $tvItem = $this->createOrderItem(
            id: 10,
            weight: 15.0,
            basePrice: 20000.0,
            productData: ['dim_l' => '100', 'dim_w' => '30', 'dim_h' => '20']
        );
        $cableItem = $this->createOrderItem(
            id: 11,
            weight: 0.1,
            basePrice: 100.0,
            productData: []
        );

        $order = $this->createMock(Order::class);
        $order->method('getBaseSubtotal')->willReturn(21000.0);
        $order->method('getAllItems')->willReturn([$tvItem, $cableItem]);

        $request = new Request([
            'package_weight' => 16.0,
            'package_items' => [
                10 => ['qty' => 1, 'weight' => 15.0],
                11 => ['qty' => 10, 'weight' => 0.1],
            ],
        ]);

        $units = $this->resolver->resolve($request, $order, CargoType::PARCEL->value, 1);

        $this->assertCount(2, $units);
        $this->assertSame(15.0, $units[0]->getWeight());
        $this->assertSame(20000.0, $units[0]->getDeclaredCost());
        $this->assertSame(100.0, $units[0]->getLength());
        $this->assertSame(30.0, $units[0]->getWidth());
        $this->assertSame(20.0, $units[0]->getHeight());

        $this->assertSame(1.0, $units[1]->getWeight());
        $this->assertSame(1000.0, $units[1]->getDeclaredCost());
        $this->assertNull($units[1]->getLength());
    }

    public function testFallsBackToSingleUnitWhenExceedingMaxDetailedUnits(): void
    {
        $this->config->method('getDimensionAttributes')->willReturn(
            new DimensionAttributes('dim_l', 'dim_w', 'dim_h')
        );

        $item = $this->createOrderItem(
            id: 1,
            weight: 1.0,
            basePrice: 10.0,
            productData: ['dim_l' => '10', 'dim_w' => '10', 'dim_h' => '10']
        );

        $order = $this->createMock(Order::class);
        $order->method('getBaseSubtotal')->willReturn(510.0);
        $order->method('getAllItems')->willReturn([$item]);

        $request = new Request([
            'package_weight' => 51.0,
            'package_items' => [
                1 => ['qty' => CargoUnitResolver::MAX_DETAILED_UNITS + 1, 'weight' => 1.0],
            ],
        ]);

        $this->logger->expects($this->once())->method('warning');

        $units = $this->resolver->resolve($request, $order, CargoType::PARCEL->value, 1);

        $this->assertCount(1, $units);
        $this->assertSame(51.0, $units[0]->getWeight());
        $this->assertSame(510.0, $units[0]->getDeclaredCost());
        $this->assertNull($units[0]->getLength());
    }

    /**
     * @param int $id
     * @param float $weight
     * @param float $basePrice
     * @param array<string, mixed> $productData
     * @return OrderItem
     */
    private function createOrderItem(
        int $id,
        float $weight,
        float $basePrice,
        array $productData
    ): OrderItem {
        $item = $this->createMock(OrderItem::class);
        $item->method('getItemId')->willReturn($id);
        $item->method('getWeight')->willReturn($weight);
        $item->method('getBasePrice')->willReturn($basePrice);
        $item->method('getIsVirtual')->willReturn(false);
        $item->method('getChildrenItems')->willReturn([]);
        $item->method('getProduct')->willReturn(new DataObject($productData));

        return $item;
    }
}
