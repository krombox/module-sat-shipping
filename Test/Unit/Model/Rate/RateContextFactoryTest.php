<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Rate;

use Krombox\SatShipping\Api\CargoUnitResolverInterface;
use Krombox\SatShipping\Api\Data\Request\CargoUnitInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterfaceFactory;
use Krombox\SatShipping\Model\Converter\WeightConverter;
use Krombox\SatShipping\Model\Rate\RateContextFactory;
use Krombox\SatShipping\Model\Resolver\ShippingDetailsResolver;
use Krombox\SatShipping\Service\CityResolver;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RateContextFactoryTest extends TestCase
{
    private WeightConverter&MockObject $weightConverter;
    private ShippingDetailsResolver&MockObject $shippingDetailsResolver;
    private CityResolver&MockObject $cityResolver;
    private ShippingDetailsInterfaceFactory&MockObject $shippingDetailsFactory;
    private CargoUnitResolverInterface&MockObject $cargoUnitResolver;
    private RateContextFactory $factory;

    protected function setUp(): void
    {
        $this->weightConverter = $this->createMock(WeightConverter::class);
        $this->shippingDetailsResolver = $this->createMock(ShippingDetailsResolver::class);
        $this->cityResolver = $this->createMock(CityResolver::class);
        $this->shippingDetailsFactory = $this->createMock(ShippingDetailsInterfaceFactory::class);
        $this->cargoUnitResolver = $this->createMock(CargoUnitResolverInterface::class);

        $this->weightConverter->method('toKg')->willReturn(2.5);

        $this->factory = new RateContextFactory(
            $this->weightConverter,
            $this->shippingDetailsResolver,
            $this->cityResolver,
            $this->shippingDetailsFactory,
            $this->cargoUnitResolver
        );
    }

    public function testCreatePrefersShippingDetailsFromQuote(): void
    {
        $quote = $this->createMock(Quote::class);
        $item = $this->createMock(AbstractItem::class);
        $item->method('getQuote')->willReturn($quote);

        $quoteDetails = $this->createMock(ShippingDetailsInterface::class);
        $this->shippingDetailsResolver->expects($this->once())
            ->method('resolve')
            ->with($quote)
            ->willReturn($quoteDetails);

        $this->cityResolver->expects($this->never())->method('resolve');

        $request = new RateRequest([
            'store_id' => 1,
            'dest_country_id' => 'UA',
            'dest_city' => 'Полтава',
            'package_weight' => 2.5,
            'package_value' => 100.0,
            'package_value_with_discount' => 100.0,
            'all_items' => [$item],
        ]);

        $unit = $this->createMock(CargoUnitInterface::class);
        $this->cargoUnitResolver->expects($this->once())
            ->method('resolve')
            ->with($request, 1)
            ->willReturn([$unit]);

        $context = $this->factory->create($request);

        $this->assertSame($quoteDetails, $context->shippingDetails);
        $this->assertSame([$unit], $context->cargoUnits);
    }

    public function testCreateFallsBackToNativeCityResolver(): void
    {
        $this->shippingDetailsResolver->expects($this->once())
            ->method('resolve')
            ->with(null)
            ->willReturn(null);

        $this->cityResolver->expects($this->once())
            ->method('resolve')
            ->with('Полтава', 'Полтавська область')
            ->willReturn('city-ref-poltava');

        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->expects($this->once())
            ->method('setCityRef')
            ->with('city-ref-poltava')
            ->willReturnSelf();

        $this->shippingDetailsFactory->expects($this->once())
            ->method('create')
            ->willReturn($details);

        $request = new RateRequest([
            'store_id' => 1,
            'dest_country_id' => 'UA',
            'dest_city' => 'Полтава',
            'dest_region_code' => 'Полтавська область',
            'package_weight' => 2.5,
            'package_value' => 100.0,
            'package_value_with_discount' => 100.0,
            'all_items' => [],
        ]);

        $context = $this->factory->create($request);

        $this->assertSame($details, $context->shippingDetails);
    }
}
