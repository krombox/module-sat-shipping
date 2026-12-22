<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Quote;

use Krombox\SatShipping\Api\BranchRepositoryInterface;
use Krombox\SatShipping\Api\CityRepositoryInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\Data\AddressInterface;

class AddressUpdater
{
    /**
     * @param CityRepositoryInterface $cityRepository
     * @param BranchRepositoryInterface $branchRepository
     */
    public function __construct(
        private readonly CityRepositoryInterface $cityRepository,
        private readonly BranchRepositoryInterface $branchRepository
    ) {
    }

    /**
     * @param AddressInterface $address
     * @param ShippingDetailsInterface $details
     * @return void
     * @throws NoSuchEntityException
     */
    public function update(AddressInterface $address, ShippingDetailsInterface $details): void
    {
        $cityRef = $details->getCityRef();
        $branchRef = $details->getBranchRef();

        $address->addData([
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF => $cityRef,
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_NAME => $this->resolveCityName($cityRef),
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF => $branchRef,
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_NAME => $this->resolveBranchName($branchRef),
            CustomAttributeList::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS => $details->getDoorAddress(),
        ]);
    }

    /**
     * @param AddressInterface $address
     * @return void
     */
    public function reset(AddressInterface $address): void
    {
        foreach (CustomAttributeList::ALL as $code) {
            $address->setData($code, null);
        }
    }

    /**
     * @param string|null $cityRef
     * @return string|null
     * @throws NoSuchEntityException
     */
    private function resolveCityName(?string $cityRef): ?string
    {
        if ($cityRef === null || $cityRef === '') {
            return null;
        }

        $city = $this->cityRepository->getByRef($cityRef);
        $region = $city->getRegion();

        return $city->getDescription() . ($region !== '' ? ', ' . $region : '');
    }

    /**
     * @param string|null $branchRef
     * @return string|null
     * @throws NoSuchEntityException
     */
    private function resolveBranchName(?string $branchRef): ?string
    {
        if ($branchRef === null || $branchRef === '') {
            return null;
        }

        $branch = $this->branchRepository->getByRef($branchRef);
        $address = $branch->getAddress();

        return $branch->getDescription() . ($address !== '' ? ', ' . $address : '');
    }
}
