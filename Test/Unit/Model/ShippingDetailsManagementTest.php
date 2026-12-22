<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model;

use Krombox\SatShipping\Api\BranchRepositoryInterface;
use Krombox\SatShipping\Api\CityRepositoryInterface;
use Krombox\SatShipping\Api\Data\BranchInterface;
use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterfaceFactory;
use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Krombox\SatShipping\Model\Checkout\ShippingInformationDataFactory;
use Krombox\SatShipping\Model\Checkout\Validator\BranchValidator;
use Krombox\SatShipping\Model\Checkout\Validator\CityValidator;
use Krombox\SatShipping\Model\Checkout\Validator\DoorAddressValidator;
use Krombox\SatShipping\Model\Data\ShippingDetails;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Krombox\SatShipping\Model\Quote\AddressUpdater;
use Krombox\SatShipping\Model\ShippingDetailsManagement;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Validation\ValidationResult;
use Magento\Framework\Validation\ValidationResultFactory;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ShippingDetailsManagementTest extends TestCase
{
    private CartRepositoryInterface&MockObject $cartRepository;
    private CityRepositoryInterface&MockObject $cityRepository;
    private BranchRepositoryInterface&MockObject $branchRepository;
    private Quote&MockObject $quote;
    private Address&MockObject $address;
    private ShippingDetailsManagement $management;

    protected function setUp(): void
    {
        $this->cartRepository = $this->createMock(CartRepositoryInterface::class);
        $this->cityRepository = $this->createMock(CityRepositoryInterface::class);
        $this->branchRepository = $this->createMock(BranchRepositoryInterface::class);

        $this->address = $this->getMockBuilder(Address::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['addData', 'getShippingMethod'])
            ->addMethods(['setCollectShippingRates'])
            ->getMock();

        $this->quote = $this->getMockBuilder(Quote::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getId', 'getShippingAddress', 'collectTotals'])
            ->addMethods(['setTotalsCollectedFlag'])
            ->getMock();
        $this->quote->method('getId')->willReturn(42);
        $this->quote->method('getShippingAddress')->willReturn($this->address);

        $this->cartRepository->method('getActive')->with(42)->willReturn($this->quote);

        $shippingDetailsFactory = $this->createMock(ShippingDetailsInterfaceFactory::class);
        $shippingDetailsFactory->method('create')
            ->willReturnCallback(static fn (): ShippingDetails => new ShippingDetails());

        $dataFactory = $this->createMock(ShippingInformationDataFactory::class);
        $dataFactory->method('create')
            ->willReturnCallback(
                static fn (array $data): ShippingInformationData => new ShippingInformationData(
                    $data['methodCode'],
                    $data['cityRef'],
                    $data['branchRef'],
                    $data['doorAddress']
                )
            );

        $validationResultFactory = $this->createMock(ValidationResultFactory::class);
        $validationResultFactory->method('create')
            ->willReturnCallback(static fn (array $data): ValidationResult => new ValidationResult($data['errors']));

        $this->management = new ShippingDetailsManagement(
            $this->cartRepository,
            new AddressUpdater($this->cityRepository, $this->branchRepository),
            $shippingDetailsFactory,
            $dataFactory,
            new CityValidator($this->cityRepository, $validationResultFactory),
            new BranchValidator($this->branchRepository, $validationResultFactory),
            new DoorAddressValidator($validationResultFactory)
        );
    }

    public function testSaveAllowsClearingAllFields(): void
    {
        $details = $this->createDetails('', '  ', null);

        $this->cityRepository->expects($this->never())->method('getByRef');
        $this->branchRepository->expects($this->never())->method('getByRef');
        $this->address->expects($this->once())->method('addData')->with([
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF => null,
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_NAME => null,
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF => null,
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_NAME => null,
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS => null,
        ]);
        $this->address->method('getShippingMethod')->willReturn('');
        $this->address->expects($this->never())->method('setCollectShippingRates');
        $this->quote->expects($this->never())->method('collectTotals');
        $this->cartRepository->expects($this->once())->method('save')->with($this->quote);

        $this->assertTrue($this->management->save(42, $details));
    }

    public function testSaveRecollectsShippingRatesAndTotalsWhenMethodIsSelected(): void
    {
        $city = $this->createMock(CityInterface::class);
        $city->method('getIsActive')->willReturn(true);
        $city->method('getDescription')->willReturn('Одеса');
        $this->cityRepository->method('getByRef')->with('city-odesa')->willReturn($city);

        $this->address->method('getShippingMethod')->willReturn('satshipping_branch');
        $this->address->expects($this->once())->method('setCollectShippingRates')->with(true);
        $this->quote->expects($this->once())->method('setTotalsCollectedFlag')->with(false);
        $this->quote->expects($this->once())->method('collectTotals');
        $this->cartRepository->expects($this->once())->method('save')->with($this->quote);

        $this->assertTrue($this->management->save(42, $this->createDetails('city-odesa', null, null)));
    }

    public function testSaveAllowsPartialCityOnlyDraft(): void
    {
        $city = $this->createMock(CityInterface::class);
        $city->method('getIsActive')->willReturn(true);
        $city->method('getDescription')->willReturn('Полтава');
        $this->cityRepository->method('getByRef')->with('city-1')->willReturn($city);

        $details = $this->createDetails(' city-1 ', '', '');

        $this->address->expects($this->once())->method('addData')->with([
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF => 'city-1',
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_NAME => 'Полтава',
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF => null,
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_NAME => null,
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS => null,
        ]);
        $this->address->method('getShippingMethod')->willReturn('');
        $this->cartRepository->expects($this->once())->method('save')->with($this->quote);

        $this->assertTrue($this->management->save(42, $details));
    }

    public function testSaveRejectsNonExistentCityWithoutSaving(): void
    {
        $this->cityRepository->method('getByRef')
            ->with('fake-city')
            ->willThrowException(new NoSuchEntityException());

        $this->cartRepository->expects($this->never())->method('save');
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('The selected SAT Shipping city is not valid.');

        $this->management->save(42, $this->createDetails('fake-city', null, null));
    }

    public function testSaveRejectsInactiveCityWithoutSaving(): void
    {
        $city = $this->createMock(CityInterface::class);
        $city->method('getIsActive')->willReturn(false);
        $this->cityRepository->method('getByRef')->with('city-1')->willReturn($city);

        $this->cartRepository->expects($this->never())->method('save');
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('The selected SAT Shipping city is no longer available.');

        $this->management->save(42, $this->createDetails('city-1', null, null));
    }

    public function testSaveRejectsBranchWithoutCityOrMismatchedCity(): void
    {
        $branch = $this->createMock(BranchInterface::class);
        $branch->method('getIsActive')->willReturn(true);
        $branch->method('getCityRef')->willReturn('city-1');
        $this->branchRepository->method('getByRef')->with('branch-1')->willReturn($branch);

        $this->cartRepository->expects($this->never())->method('save');
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('The selected SAT Shipping branch is not available for the chosen city.');

        $this->management->save(42, $this->createDetails(null, 'branch-1', null));
    }

    private function createDetails(?string $cityRef, ?string $branchRef, ?string $doorAddress): ShippingDetailsInterface
    {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->method('getCityRef')->willReturn($cityRef);
        $details->method('getBranchRef')->willReturn($branchRef);
        $details->method('getDoorAddress')->willReturn($doorAddress);

        return $details;
    }
}
