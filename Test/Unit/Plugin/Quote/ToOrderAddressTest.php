<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Plugin\Quote;

use Krombox\SatShipping\Api\CityRepositoryInterface;
use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodPool;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Krombox\SatShipping\Model\Resolver\RegionResolver;
use Krombox\SatShipping\Plugin\Quote\ToOrderAddress;
use Magento\Directory\Model\Region;
use Magento\Quote\Model\Quote\Address as QuoteAddress;
use Magento\Quote\Model\Quote\Address\ToOrderAddress as ToOrderAddressConverter;
use Magento\Sales\Model\Order\Address as OrderAddress;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ToOrderAddressTest extends TestCase
{
    private CityRepositoryInterface&MockObject $cityRepository;
    private RegionResolver&MockObject $regionResolver;
    private DeliveryMethodPool&MockObject $methodPool;
    private ToOrderAddress $plugin;

    protected function setUp(): void
    {
        $this->cityRepository = $this->createMock(CityRepositoryInterface::class);
        $this->regionResolver = $this->createMock(RegionResolver::class);
        $this->methodPool = $this->createMock(DeliveryMethodPool::class);
        $this->methodPool->method('has')->willReturnMap([
            ['branch', true],
            ['doors', true],
        ]);
        $this->plugin = new ToOrderAddress($this->cityRepository, $this->regionResolver, $this->methodPool);
    }

    public function testAfterConvertSkipsBillingAndNonSatShippingAddresses(): void
    {
        $subject = $this->createMock(ToOrderAddressConverter::class);
        $quoteAddress = $this->createMock(QuoteAddress::class);
        $quoteAddress->method('getShippingMethod')->willReturn('flatrate_flatrate');
        $quoteAddress->method('getData')->willReturnMap([
            ['address_type', null, QuoteAddress::TYPE_SHIPPING],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF, null, 'city-1'],
        ]);

        $orderAddress = $this->createMock(OrderAddress::class);
        $orderAddress->expects($this->never())->method('setData');
        $orderAddress->expects($this->never())->method('setCity');
        $orderAddress->expects($this->never())->method('setStreet');

        $this->assertSame($orderAddress, $this->plugin->afterConvert($subject, $orderAddress, $quoteAddress));
    }

    public function testAfterConvertAppliesSatCityRegionAndBranchStreetOnBranchMethod(): void
    {
        $subject = $this->createMock(ToOrderAddressConverter::class);
        $quoteAddress = $this->createMock(QuoteAddress::class);
        $quoteAddress->method('getShippingMethod')->willReturn('satshipping_branch');
        $quoteAddress->method('getData')->willReturnMap([
            ['address_type', null, QuoteAddress::TYPE_SHIPPING],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF, null, 'city-odesa'],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_NAME, null, 'Одеса, ОДЕСЬКА ОБЛАСТЬ'],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF, null, 'branch-2'],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_NAME, null, 'Одеса № 2, Старокиївське шосе, 19 км'],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS, null, 'Stale door street'],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_PAYER_TYPE, null, 'Отправитель'],
        ]);

        $city = $this->createMock(CityInterface::class);
        $city->method('getDescription')->willReturn('Одеса');
        $city->method('getRegion')->willReturn('ОДЕСЬКА ОБЛАСТЬ');
        $this->cityRepository->method('getByRef')->with('city-odesa')->willReturn($city);

        $region = $this->createMock(Region::class);
        $region->method('getId')->willReturn(1099);
        $region->method('getName')->willReturn('Одеська область');
        $this->regionResolver->method('resolve')->with('ОДЕСЬКА ОБЛАСТЬ', 'UA')->willReturn($region);

        $orderAddress = $this->createMock(OrderAddress::class);
        $orderAddress->method('getCountryId')->willReturn('UA');
        $orderAddress->expects($this->once())->method('setCity')->with('Одеса');
        $orderAddress->expects($this->once())
            ->method('setStreet')
            ->with(['Одеса № 2, Старокиївське шосе, 19 км']);
        $orderAddress->expects($this->once())->method('setRegionId')->with(1099);
        $orderAddress->expects($this->once())->method('setRegion')->with('Одеська область');
        $orderAddress->expects($this->once())->method('setPostcode')->with(null);
        $orderAddress->expects($this->once())->method('setCustomerAddressId')->with(null);

        $this->assertSame($orderAddress, $this->plugin->afterConvert($subject, $orderAddress, $quoteAddress));
    }

    public function testAfterConvertUsesDoorAddressOnDoorsMethod(): void
    {
        $subject = $this->createMock(ToOrderAddressConverter::class);
        $quoteAddress = $this->createMock(QuoteAddress::class);
        $quoteAddress->method('getShippingMethod')->willReturn('satshipping_doors');
        $quoteAddress->method('getData')->willReturnMap([
            ['address_type', null, QuoteAddress::TYPE_SHIPPING],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF, null, 'city-odesa'],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_NAME, null, 'Одеса'],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF, null, 'branch-2'],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_NAME, null, 'Одеса № 2'],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS, null, 'вул. Дерибасівська, 1'],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_PAYER_TYPE, null, null],
        ]);

        $city = $this->createMock(CityInterface::class);
        $city->method('getDescription')->willReturn('Одеса');
        $city->method('getRegion')->willReturn('');
        $this->cityRepository->method('getByRef')->with('city-odesa')->willReturn($city);

        $orderAddress = $this->createMock(OrderAddress::class);
        $orderAddress->expects($this->once())->method('setCity')->with('Одеса');
        $orderAddress->expects($this->once())->method('setStreet')->with(['вул. Дерибасівська, 1']);

        $this->assertSame($orderAddress, $this->plugin->afterConvert($subject, $orderAddress, $quoteAddress));
    }

    public function testAfterConvertDoesNotCallSetDataWhenAllAttributesAreNull(): void
    {
        $subject = $this->createMock(ToOrderAddressConverter::class);
        $quoteAddress = $this->createMock(QuoteAddress::class);
        $quoteAddress->method('getData')->willReturn(null);

        $orderAddress = $this->createMock(OrderAddress::class);
        $orderAddress->expects($this->never())->method('setData');

        $this->assertSame($orderAddress, $this->plugin->afterConvert($subject, $orderAddress, $quoteAddress));
    }
}
