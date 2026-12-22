<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Carrier;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodInterface;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodPool;
use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Config\MethodConfig;
use Krombox\SatShipping\Model\PayerType;
use Krombox\SatShipping\Model\Rate\RateContext;
use Krombox\SatShipping\Model\Rate\RateContextFactory;
use Krombox\SatShipping\Model\Rate\RatePriceResolver;
use Krombox\SatShipping\Model\Resolver\PayerTypeResolver;
use Krombox\SatShipping\Model\Shipment\WaybillCreator;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Directory\Helper\Data as DirectoryHelper;
use Magento\Directory\Model\CountryFactory;
use Magento\Directory\Model\CurrencyFactory;
use Magento\Directory\Model\RegionFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Xml\Security;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Address\RateResult\ErrorFactory;
use Magento\Quote\Model\Quote\Address\RateResult\Method;
use Magento\Quote\Model\Quote\Address\RateResult\MethodFactory;
use Magento\Shipping\Model\Rate\Result;
use Magento\Shipping\Model\Rate\ResultFactory;
use Magento\Shipping\Model\Simplexml\ElementFactory;
use Magento\Shipping\Model\Tracking\Result\ErrorFactory as TrackErrorFactory;
use Magento\Shipping\Model\Tracking\Result\StatusFactory as TrackStatusFactory;
use Magento\Shipping\Model\Tracking\ResultFactory as TrackResultFactory;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class SatShippingTest extends TestCase
{
    private ScopeConfigInterface&MockObject $scopeConfig;
    private DeliveryMethodPool&MockObject $methodPool;
    private RateContextFactory&MockObject $rateContextFactory;
    private RatePriceResolver&MockObject $ratePriceResolver;
    private SatShipping $carrier;

    protected function setUp(): void
    {
        $this->scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $this->scopeConfig->method('isSetFlag')->willReturn(true);
        $this->scopeConfig->method('getValue')->willReturn('SAT Shipping');

        $rateFactory = $this->createMock(ResultFactory::class);
        $rateFactory->method('create')->willReturnCallback(
            fn (): Result => new Result($this->createMock(StoreManagerInterface::class))
        );

        $rateMethodFactory = $this->createMock(MethodFactory::class);
        $rateMethodFactory->method('create')->willReturnCallback(
            function (): Method {
                $priceCurrency = $this->createMock(PriceCurrencyInterface::class);
                $priceCurrency->method('round')->willReturnArgument(0);

                return new Method($priceCurrency);
            }
        );

        $this->methodPool = $this->createMock(DeliveryMethodPool::class);
        $this->rateContextFactory = $this->createMock(RateContextFactory::class);

        $this->ratePriceResolver = $this->createMock(RatePriceResolver::class);

        $payerTypeResolver = $this->createMock(PayerTypeResolver::class);
        $payerTypeResolver->method('resolve')->willReturn(PayerType::SENDER);

        $this->carrier = new SatShipping(
            $this->scopeConfig,
            $this->createMock(ErrorFactory::class),
            $this->createMock(LoggerInterface::class),
            $this->createMock(Security::class),
            $this->createMock(ElementFactory::class),
            $rateFactory,
            $rateMethodFactory,
            $this->createMock(TrackResultFactory::class),
            $this->createMock(TrackErrorFactory::class),
            $this->createMock(TrackStatusFactory::class),
            $this->createMock(RegionFactory::class),
            $this->createMock(CountryFactory::class),
            $this->createMock(CurrencyFactory::class),
            $this->createMock(DirectoryHelper::class),
            $this->createMock(StockRegistryInterface::class),
            $this->methodPool,
            $this->rateContextFactory,
            $this->ratePriceResolver,
            $payerTypeResolver,
            $this->createMock(WaybillCreator::class)
        );
    }

    public function testCollectRatesReturnsAllMethodsWhenNoCitySelected(): void
    {
        $branch = $this->createDeliveryMethod('branch', false);
        $doors = $this->createDeliveryMethod('doors', false);

        $this->ratePriceResolver->method('resolve')->willReturn(10.0);
        $this->methodPool->method('getEnabled')->with(1)->willReturn([$branch, $doors]);
        $this->rateContextFactory->method('create')->willReturn(
            new RateContext(1, 'UA', 1.0, 50.0, 50.0, null)
        );

        $result = $this->carrier->collectRates(new RateRequest());

        $this->assertInstanceOf(Result::class, $result);
        $this->assertSame(['branch', 'doors'], $this->extractMethodCodes($result));
    }

    public function testCollectRatesHidesUnsupportedMethodWhenCitySelected(): void
    {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->method('getCityRef')->willReturn('city-ref');

        $branch = $this->createDeliveryMethod('branch', true);
        $doors = $this->createDeliveryMethod('doors', false);

        $this->ratePriceResolver->method('resolve')->willReturn(10.0);
        $this->methodPool->method('getEnabled')->with(1)->willReturn([$branch, $doors]);
        $this->rateContextFactory->method('create')->willReturn(
            new RateContext(1, 'UA', 1.0, 50.0, 50.0, $details)
        );

        $result = $this->carrier->collectRates(new RateRequest());

        $this->assertInstanceOf(Result::class, $result);
        $this->assertSame(['branch'], $this->extractMethodCodes($result));
    }

    public function testCollectRatesHidesMethodWhenDynamicRateCalculationFails(): void
    {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->method('getCityRef')->willReturn('city-ref');

        $branch = $this->createDeliveryMethod('branch', true);
        $doors = $this->createDeliveryMethod('doors', true);

        $this->ratePriceResolver->method('resolve')->willReturnOnConsecutiveCalls(null, 120.0);
        $this->methodPool->method('getEnabled')->with(1)->willReturn([$branch, $doors]);
        $this->rateContextFactory->method('create')->willReturn(
            new RateContext(1, 'UA', 1.0, 50.0, 50.0, $details)
        );

        $result = $this->carrier->collectRates(new RateRequest());

        $this->assertInstanceOf(Result::class, $result);
        $this->assertSame(['doors'], $this->extractMethodCodes($result));
    }

    public function testCollectRatesReturnsFalseWhenNoMethodSupportedForCity(): void
    {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->method('getCityRef')->willReturn('city-ref');

        $branch = $this->createDeliveryMethod('branch', false);
        $doors = $this->createDeliveryMethod('doors', false);

        $this->methodPool->method('getEnabled')->with(1)->willReturn([$branch, $doors]);
        $this->rateContextFactory->method('create')->willReturn(
            new RateContext(1, 'UA', 1.0, 50.0, 50.0, $details)
        );

        $this->assertFalse($this->carrier->collectRates(new RateRequest()));
    }

    private function createDeliveryMethod(string $code, bool $hasRecipient): DeliveryMethodInterface
    {
        $config = $this->createMock(MethodConfig::class);
        $config->method('getTitle')->willReturn(ucfirst($code));

        $method = $this->createMock(DeliveryMethodInterface::class);
        $method->method('getCode')->willReturn($code);
        $method->method('getConfig')->willReturn($config);
        $method->method('hasRecipient')->willReturn($hasRecipient);

        return $method;
    }

    /**
     * @param Result $result
     * @return string[]
     */
    private function extractMethodCodes(Result $result): array
    {
        return array_map(
            static fn (Method $rate): string => (string)$rate->getMethod(),
            $result->getAllRates()
        );
    }
}
