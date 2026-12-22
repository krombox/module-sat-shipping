<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\CheckoutConfigProvider;
use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\Resolver\ShippingDetailsResolver;
use Krombox\SatShipping\Service\BranchOptionsProvider;
use Krombox\SatShipping\Service\CityOptionsProvider;
use Krombox\SatShipping\Service\CityResolver;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\TestCase;

class CheckoutConfigProviderTest extends TestCase
{
    public function testGetConfigUsesCityAndBranchOptionsProvidersWithResolvedCityRef(): void
    {
        $quote = $this->createMock(Quote::class);
        $checkoutSession = $this->createMock(CheckoutSession::class);
        $checkoutSession->expects($this->once())->method('getQuote')->willReturn($quote);

        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->method('getCityRef')->willReturn('city-lviv');
        $details->method('getBranchRef')->willReturn('branch-1');
        $details->method('getDoorAddress')->willReturn('vul. Test 1');

        $resolver = $this->createMock(ShippingDetailsResolver::class);
        $resolver->expects($this->once())
            ->method('resolve')
            ->with($quote)
            ->willReturn($details);

        $expectedCities = [
            [
                'ref' => 'city-lviv',
                'description' => 'Львів',
                'region' => 'ЛЬВІВСЬКА ОБЛАСТЬ',
                'district' => 'місто',
                'has_branch' => true,
                'has_door_delivery' => true,
            ],
        ];
        $expectedBranches = [
            [
                'ref' => 'branch-1',
                'description' => 'Львів № 1',
                'address' => 'вул. Конюшинна, 21',
                'number' => '001',
            ],
        ];

        $cityOptionsProvider = $this->createMock(CityOptionsProvider::class);
        $cityOptionsProvider->expects($this->once())
            ->method('getInitialCities')
            ->with('city-lviv')
            ->willReturn($expectedCities);

        $branchOptionsProvider = $this->createMock(BranchOptionsProvider::class);
        $branchOptionsProvider->expects($this->once())
            ->method('getByCityRef')
            ->with('city-lviv')
            ->willReturn($expectedBranches);

        $cityResolver = $this->createMock(CityResolver::class);
        $cityResolver->expects($this->never())->method('resolve');

        $config = $this->createMock(Config::class);
        $config->method('isEnabled')->willReturn(true);

        $provider = new CheckoutConfigProvider(
            $checkoutSession,
            $config,
            $resolver,
            $cityOptionsProvider,
            $branchOptionsProvider,
            $cityResolver
        );

        $this->assertSame([
            'satShipping' => [
                'carrierCode' => SatShipping::CARRIER_CODE,
                'methodBranch' => SatShipping::METHOD_BRANCH,
                'methodDoors' => SatShipping::METHOD_DOORS,
                'cities' => $expectedCities,
                'branches' => $expectedBranches,
                'cityRef' => 'city-lviv',
                'branchRef' => 'branch-1',
                'doorAddress' => 'vul. Test 1',
            ],
        ], $provider->getConfig());
    }

    public function testGetConfigReturnsEmptyArrayWhenCarrierIsDisabled(): void
    {
        $checkoutSession = $this->createMock(CheckoutSession::class);
        $checkoutSession->expects($this->never())->method('getQuote');

        $config = $this->createMock(Config::class);
        $config->method('isEnabled')->willReturn(false);

        $cityOptionsProvider = $this->createMock(CityOptionsProvider::class);
        $cityOptionsProvider->expects($this->never())->method('getInitialCities');

        $provider = new CheckoutConfigProvider(
            $checkoutSession,
            $config,
            $this->createMock(ShippingDetailsResolver::class),
            $cityOptionsProvider,
            $this->createMock(BranchOptionsProvider::class),
            $this->createMock(CityResolver::class)
        );

        $this->assertSame([], $provider->getConfig());
    }
}
