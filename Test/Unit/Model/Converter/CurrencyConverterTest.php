<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Converter;

use Krombox\SatShipping\Model\Converter\CurrencyConverter;
use Magento\Directory\Model\Currency;
use Magento\Directory\Model\CurrencyFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class CurrencyConverterTest extends TestCase
{
    private StoreManagerInterface&MockObject $storeManager;
    private CurrencyFactory&MockObject $currencyFactory;
    private PriceCurrencyInterface&MockObject $priceCurrency;
    private LoggerInterface&MockObject $logger;
    private CurrencyConverter $converter;

    protected function setUp(): void
    {
        $this->storeManager = $this->createMock(StoreManagerInterface::class);
        $this->currencyFactory = $this->createMock(CurrencyFactory::class);
        $this->priceCurrency = $this->createMock(PriceCurrencyInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->priceCurrency->method('round')->willReturnCallback(
            static fn (float $price): float => round($price, 2)
        );

        $this->converter = new CurrencyConverter(
            $this->storeManager,
            $this->currencyFactory,
            $this->priceCurrency,
            $this->logger
        );
    }

    public function testReturnsAmountUnchangedWhenBaseCurrencyIsUah(): void
    {
        $this->mockBaseCurrency('UAH');
        $this->currencyFactory->expects($this->never())->method('create');

        $this->assertSame(1000.0, $this->converter->toUah(1000.0, 1));
        $this->assertSame(250.5, $this->converter->fromUah(250.5, 1));
    }

    public function testConvertsToAndFromUahUsingAnyRate(): void
    {
        $this->mockBaseCurrency('USD');

        $currency = $this->createMock(Currency::class);
        $currency->method('load')->with('USD')->willReturnSelf();
        $currency->method('getAnyRate')->with('UAH')->willReturn('41.5');
        $this->currencyFactory->method('create')->willReturn($currency);

        $this->assertSame(4150.0, $this->converter->toUah(100.0, 1));
        $this->assertSame(10.0, $this->converter->fromUah(415.0, 1));
    }

    public function testReturnsAmountUnchangedWhenExplicitFromCurrencyIsUah(): void
    {
        $this->storeManager->expects($this->never())->method('getStore');
        $this->currencyFactory->expects($this->never())->method('create');

        $this->assertSame(4000.0, $this->converter->toUah(4000.0, 1, 'UAH'));
    }

    public function testConvertsFromExplicitCurrencyToUah(): void
    {
        $this->storeManager->expects($this->never())->method('getStore');

        $currency = $this->createMock(Currency::class);
        $currency->method('load')->with('EUR')->willReturnSelf();
        $currency->method('getAnyRate')->with('UAH')->willReturn('45.0');
        $this->currencyFactory->method('create')->willReturn($currency);

        $this->assertSame(4500.0, $this->converter->toUah(100.0, 1, 'EUR'));
    }

    public function testThrowsWhenNoRateConfigured(): void
    {
        $this->mockBaseCurrency('USD');

        $currency = $this->createMock(Currency::class);
        $currency->method('load')->with('USD')->willReturnSelf();
        $currency->method('getAnyRate')->with('UAH')->willReturn(false);
        $this->currencyFactory->method('create')->willReturn($currency);

        $this->logger->expects($this->once())->method('critical');
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Can\'t convert currency between "USD" and "UAH" for SAT Shipping.');

        $this->converter->toUah(100.0, 1);
    }

    /**
     * @param string $code
     */
    private function mockBaseCurrency(string $code): void
    {
        $store = $this->createMock(Store::class);
        $store->method('getBaseCurrencyCode')->willReturn($code);
        $this->storeManager->method('getStore')->with(1)->willReturn($store);
    }
}
