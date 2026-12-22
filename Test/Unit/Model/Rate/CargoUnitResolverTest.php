<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Rate;

use Krombox\SatShipping\Api\Data\Request\CargoUnitInterfaceFactory;
use Krombox\SatShipping\Model\Api\Request\CargoUnit;
use Krombox\SatShipping\Model\CargoType;
use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\Converter\WeightConverter;
use Krombox\SatShipping\Model\Data\DimensionAttributes;
use Krombox\SatShipping\Model\Data\Dimensions;
use Krombox\SatShipping\Model\Data\DimensionsFactory;
use Krombox\SatShipping\Model\Rate\CargoUnitResolver;
use Krombox\SatShipping\Model\Resolver\DimensionResolver;
use Magento\Catalog\Model\Product;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Item as QuoteItem;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class CargoUnitResolverTest extends TestCase
{
    private Config&MockObject $config;
    private WeightConverter&MockObject $weightConverter;
    private CargoUnitInterfaceFactory&MockObject $cargoUnitFactory;
    private LoggerInterface&MockObject $logger;
    private CargoUnitResolver $resolver;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->weightConverter = $this->createMock(WeightConverter::class);
        $this->cargoUnitFactory = $this->createMock(CargoUnitInterfaceFactory::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->config->method('getCargoType')->willReturn(CargoType::PARCEL->value);
        $this->weightConverter->method('toKg')->willReturnCallback(
            static fn (float $weight): float => $weight > 0 ? $weight : 1.0
        );
        $this->cargoUnitFactory->method('create')->willReturnCallback(
            static fn (array $data): CargoUnit => new CargoUnit(
                weight: $data['weight'],
                declaredCost: $data['declaredCost'],
                cargoType: $data['cargoType'],
                description: $data['description'] ?? null,
                length: $data['length'] ?? null,
                width: $data['width'] ?? null,
                height: $data['height'] ?? null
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

        $this->resolver = new CargoUnitResolver(
            $this->config,
            $this->weightConverter,
            $this->cargoUnitFactory,
            $this->logger,
            new DimensionResolver($dimensionsFactory)
        );
    }

    public function testReturnsSingleFallbackUnitWhenAttributesIncomplete(): void
    {
        $this->config->method('getDimensionAttributes')->willReturn(null);

        $request = new RateRequest([
            'package_weight' => 5.0,
            'package_value' => 1200.0,
        ]);

        $units = $this->resolver->resolve($request, 1);

        $this->assertCount(1, $units);
        $this->assertSame(5.0, $units[0]->getWeight());
        $this->assertSame(1200.0, $units[0]->getDeclaredCost());
        $this->assertNull($units[0]->getLength());
        $this->assertNull($units[0]->getWidth());
        $this->assertNull($units[0]->getHeight());
    }

    public function testExpandsSimpleProductByQtyWithDimensions(): void
    {
        $this->configureAllDimensions();

        $item = $this->createItem(
            qty: 2,
            weight: 3.0,
            basePrice: 500.0,
            productData: ['dim_l' => '50', 'dim_w' => '40', 'dim_h' => '30']
        );

        $request = new RateRequest([
            'package_weight' => 6.0,
            'package_value' => 1000.0,
            'all_items' => [$item],
        ]);

        $units = $this->resolver->resolve($request, 1);

        $this->assertCount(2, $units);
        foreach ($units as $unit) {
            $this->assertSame(3.0, $unit->getWeight());
            $this->assertSame(500.0, $unit->getDeclaredCost());
            $this->assertSame(50.0, $unit->getLength());
            $this->assertSame(40.0, $unit->getWidth());
            $this->assertSame(30.0, $unit->getHeight());
        }
    }

    public function testOmitsDimensionsWhenAnyDimensionIsMissing(): void
    {
        $this->configureAllDimensions();

        $item = $this->createItem(
            qty: 1,
            weight: 2.0,
            basePrice: 300.0,
            productData: ['dim_l' => '100', 'dim_w' => '50', 'dim_h' => null]
        );

        $request = new RateRequest([
            'package_weight' => 2.0,
            'package_value' => 300.0,
            'all_items' => [$item],
        ]);

        $units = $this->resolver->resolve($request, 1);

        $this->assertCount(1, $units);
        $this->assertNull($units[0]->getLength());
        $this->assertNull($units[0]->getWidth());
        $this->assertNull($units[0]->getHeight());
    }

    public function testUsesChildDimensionsAndParentPriceForConfigurable(): void
    {
        $this->configureAllDimensions();

        $parent = $this->getMockBuilder(QuoteItem::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getProductType'])
            ->addMethods(['getHasChildren', 'getBasePrice'])
            ->getMock();
        $parent->method('getHasChildren')->willReturn(true);
        $parent->method('getProductType')->willReturn('configurable');
        $parent->method('getBasePrice')->willReturn(750.0);

        $child = $this->createItem(
            qty: 2,
            weight: 1.5,
            basePrice: 0.0,
            productData: ['dim_l' => '20', 'dim_w' => '15', 'dim_h' => '10'],
            parent: $parent
        );

        $virtual = $this->createItem(
            qty: 1,
            weight: 0.0,
            basePrice: 100.0,
            productData: [],
            isVirtual: true
        );

        $request = new RateRequest([
            'package_weight' => 3.0,
            'package_value' => 1600.0,
            'all_items' => [$parent, $child, $virtual],
        ]);

        $units = $this->resolver->resolve($request, 1);

        $this->assertCount(2, $units);
        $this->assertSame(750.0, $units[0]->getDeclaredCost());
        $this->assertSame(20.0, $units[0]->getLength());
    }

    public function testFallsBackToSingleUnitWhenExceedingMaxDetailedUnits(): void
    {
        $this->configureAllDimensions();

        $item = $this->createItem(
            qty: CargoUnitResolver::MAX_DETAILED_UNITS + 1,
            weight: 1.0,
            basePrice: 10.0,
            productData: ['dim_l' => '10', 'dim_w' => '10', 'dim_h' => '10']
        );

        $this->logger->expects($this->once())->method('warning');

        $request = new RateRequest([
            'package_weight' => 51.0,
            'package_value' => 510.0,
            'all_items' => [$item],
        ]);

        $units = $this->resolver->resolve($request, 1);

        $this->assertCount(1, $units);
        $this->assertSame(51.0, $units[0]->getWeight());
        $this->assertSame(510.0, $units[0]->getDeclaredCost());
        $this->assertNull($units[0]->getLength());
    }

    public function testAggregatesWeightOnlyItemsIntoSingleRowAlongsideDimensionedItems(): void
    {
        $this->configureAllDimensions();

        $tv = $this->createItem(
            qty: 1,
            weight: 15.0,
            basePrice: 20000.0,
            productData: ['dim_l' => '100', 'dim_w' => '30', 'dim_h' => '20']
        );
        $cables = $this->createItem(
            qty: 10,
            weight: 0.1,
            basePrice: 100.0,
            productData: []
        );

        $request = new RateRequest([
            'package_weight' => 16.0,
            'package_value' => 21000.0,
            'all_items' => [$tv, $cables],
        ]);

        $units = $this->resolver->resolve($request, 1);

        $this->assertCount(2, $units);
        $this->assertSame(15.0, $units[0]->getWeight());
        $this->assertSame(20000.0, $units[0]->getDeclaredCost());
        $this->assertSame(100.0, $units[0]->getLength());
        $this->assertSame(30.0, $units[0]->getWidth());
        $this->assertSame(20.0, $units[0]->getHeight());

        $this->assertSame(1.0, $units[1]->getWeight());
        $this->assertSame(1000.0, $units[1]->getDeclaredCost());
        $this->assertNull($units[1]->getLength());
        $this->assertNull($units[1]->getWidth());
        $this->assertNull($units[1]->getHeight());
    }

    private function configureAllDimensions(): void
    {
        $this->config->method('getDimensionAttributes')->willReturn(
            new DimensionAttributes('dim_l', 'dim_w', 'dim_h')
        );
    }

    /**
     * @param float $qty
     * @param float $weight
     * @param float $basePrice
     * @param array<string, mixed> $productData
     * @param QuoteItem|null $parent
     * @param bool $isVirtual
     * @return QuoteItem
     */
    private function createItem(
        float $qty,
        float $weight,
        float $basePrice,
        array $productData,
        ?QuoteItem $parent = null,
        bool $isVirtual = false
    ): QuoteItem {
        $product = $this->createMock(Product::class);
        $product->method('isVirtual')->willReturn($isVirtual);
        $product->method('getData')->willReturnCallback(
            static fn (?string $key = null): mixed => $key !== null ? ($productData[$key] ?? null) : $productData
        );

        $item = $this->getMockBuilder(QuoteItem::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getProduct', 'getTotalQty', 'getParentItem'])
            ->addMethods(['getHasChildren', 'getWeight', 'getBasePrice'])
            ->getMock();

        $item->method('getHasChildren')->willReturn(false);
        $item->method('getProduct')->willReturn($product);
        $item->method('getTotalQty')->willReturn($qty);
        $item->method('getWeight')->willReturn($weight);
        $item->method('getBasePrice')->willReturn($basePrice);
        $item->method('getParentItem')->willReturn($parent);

        return $item;
    }
}
