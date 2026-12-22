<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Quote;

use Krombox\SatShipping\Api\BranchRepositoryInterface;
use Krombox\SatShipping\Api\CityRepositoryInterface;
use Krombox\SatShipping\Api\Data\BranchInterface;
use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Krombox\SatShipping\Model\Quote\AddressUpdater;
use Magento\Quote\Model\Quote\Address as QuoteAddress;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AddressUpdaterTest extends TestCase
{
    private CityRepositoryInterface&MockObject $cityRepository;
    private BranchRepositoryInterface&MockObject $branchRepository;
    private AddressUpdater $updater;

    protected function setUp(): void
    {
        $this->cityRepository = $this->createMock(CityRepositoryInterface::class);
        $this->branchRepository = $this->createMock(BranchRepositoryInterface::class);
        $this->updater = new AddressUpdater($this->cityRepository, $this->branchRepository);
    }

    public function testUpdateResolvesNamesAndSetsCustomAttributesWithoutMutatingDefaultFields(): void
    {
        $city = $this->createMock(CityInterface::class);
        $city->method('getDescription')->willReturn('Kyiv');
        $city->method('getRegion')->willReturn('KYIV REGION');
        $this->cityRepository->expects($this->once())->method('getByRef')->with('city-1')->willReturn($city);

        $branch = $this->createMock(BranchInterface::class);
        $branch->method('getDescription')->willReturn('Kyiv #1');
        $branch->method('getAddress')->willReturn('1 Main St');
        $this->branchRepository->expects($this->once())->method('getByRef')->with('branch-1')->willReturn($branch);

        $details = $this->createDetails('city-1', 'branch-1', 'Khreshchatyk 1');
        $address = $this->createMock(QuoteAddress::class);

        $address->expects($this->once())
            ->method('addData')
            ->with([
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF => 'city-1',
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_NAME => 'Kyiv, KYIV REGION',
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF => 'branch-1',
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_NAME => 'Kyiv #1, 1 Main St',
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS => 'Khreshchatyk 1',
            ]);
        $address->expects($this->never())->method('setCity');
        $address->expects($this->never())->method('setStreet');

        $this->updater->update($address, $details);
    }

    public function testUpdateOmitsCommaWhenRegionOrBranchAddressIsEmpty(): void
    {
        $city = $this->createMock(CityInterface::class);
        $city->method('getDescription')->willReturn('Kyiv');
        $city->method('getRegion')->willReturn('');
        $this->cityRepository->method('getByRef')->with('city-1')->willReturn($city);

        $branch = $this->createMock(BranchInterface::class);
        $branch->method('getDescription')->willReturn('Kyiv #1');
        $branch->method('getAddress')->willReturn('');
        $this->branchRepository->method('getByRef')->with('branch-1')->willReturn($branch);

        $details = $this->createDetails('city-1', 'branch-1', null);
        $address = $this->createMock(QuoteAddress::class);

        $address->expects($this->once())
            ->method('addData')
            ->with([
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF => 'city-1',
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_NAME => 'Kyiv',
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF => 'branch-1',
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_NAME => 'Kyiv #1',
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS => null,
            ]);

        $this->updater->update($address, $details);
    }

    public function testUpdateSkipsRepositoryCallsWhenRefsAreNull(): void
    {
        $this->cityRepository->expects($this->never())->method('getByRef');
        $this->branchRepository->expects($this->never())->method('getByRef');

        $details = $this->createDetails(null, null, null);
        $address = $this->createMock(QuoteAddress::class);

        $address->expects($this->once())
            ->method('addData')
            ->with([
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF => null,
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_NAME => null,
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF => null,
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_NAME => null,
                CustomAttributeList::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS => null,
            ]);

        $this->updater->update($address, $details);
    }

    public function testResetClearsAllCustomAttributes(): void
    {
        $address = $this->createMock(QuoteAddress::class);
        $cleared = [];

        $address->expects($this->exactly(count(CustomAttributeList::ALL)))
            ->method('setData')
            ->willReturnCallback(
                static function (string $key, mixed $value) use (&$cleared, $address): QuoteAddress {
                    $cleared[$key] = $value;
                    return $address;
                }
            );

        $this->updater->reset($address);

        $this->assertSame(array_fill_keys(CustomAttributeList::ALL, null), $cleared);
    }

    private function createDetails(
        ?string $cityRef,
        ?string $branchRef,
        ?string $doorAddress
    ): ShippingDetailsInterface {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->method('getCityRef')->willReturn($cityRef);
        $details->method('getBranchRef')->willReturn($branchRef);
        $details->method('getDoorAddress')->willReturn($doorAddress);

        return $details;
    }
}
