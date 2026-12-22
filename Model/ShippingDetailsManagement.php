<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterfaceFactory;
use Krombox\SatShipping\Api\ShippingDetailsManagementInterface;
use Krombox\SatShipping\Model\Checkout\ShippingInformationDataFactory;
use Krombox\SatShipping\Model\Checkout\Validator\BranchValidator;
use Krombox\SatShipping\Model\Checkout\Validator\CityValidator;
use Krombox\SatShipping\Model\Checkout\Validator\DoorAddressValidator;
use Krombox\SatShipping\Model\Quote\AddressUpdater;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;

class ShippingDetailsManagement implements ShippingDetailsManagementInterface
{
    /**
     * @param CartRepositoryInterface $cartRepository
     * @param AddressUpdater $addressUpdater
     * @param ShippingDetailsInterfaceFactory $shippingDetailsFactory
     * @param ShippingInformationDataFactory $shippingInformationDataFactory
     * @param CityValidator $cityValidator
     * @param BranchValidator $branchValidator
     * @param DoorAddressValidator $doorAddressValidator
     */
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly AddressUpdater $addressUpdater,
        private readonly ShippingDetailsInterfaceFactory $shippingDetailsFactory,
        private readonly ShippingInformationDataFactory $shippingInformationDataFactory,
        private readonly CityValidator $cityValidator,
        private readonly BranchValidator $branchValidator,
        private readonly DoorAddressValidator $doorAddressValidator
    ) {
    }

    /**
     * @inheritdoc
     */
    public function save(int $cartId, ShippingDetailsInterface $details): bool
    {
        /** @var Quote $quote */
        $quote = $this->cartRepository->getActive($cartId);
        $address = $quote->getShippingAddress();

        $cityRef = $this->normalize($details->getCityRef());
        $branchRef = $this->normalize($details->getBranchRef());
        $doorAddress = $this->normalize($details->getDoorAddress());

        $this->validate($cityRef, $branchRef, $doorAddress);

        $normalizedDetails = $this->shippingDetailsFactory->create()
            ->setCityRef($cityRef)
            ->setBranchRef($branchRef)
            ->setDoorAddress($doorAddress);

        $this->addressUpdater->update($address, $normalizedDetails);

        if ((string)$address->getShippingMethod() !== '') {
            $address->setCollectShippingRates(true);
            $quote->setTotalsCollectedFlag(false);
            $quote->collectTotals();
        }

        $this->cartRepository->save($quote);

        return true;
    }

    /**
     * @param string|null $cityRef
     * @param string|null $branchRef
     * @param string|null $doorAddress
     * @return void
     * @throws LocalizedException
     */
    private function validate(?string $cityRef, ?string $branchRef, ?string $doorAddress): void
    {
        $data = $this->shippingInformationDataFactory->create([
            'methodCode' => '',
            'cityRef' => $cityRef ?? '',
            'branchRef' => $branchRef ?? '',
            'doorAddress' => $doorAddress ?? '',
        ]);

        $errors = array_merge(
            $cityRef !== null ? $this->cityValidator->validate($data)->getErrors() : [],
            $branchRef !== null ? $this->branchValidator->validate($data)->getErrors() : [],
            $doorAddress !== null ? $this->doorAddressValidator->validate($data)->getErrors() : []
        );

        if ($errors !== []) {
            throw new LocalizedException(__(implode(' ', $errors)));
        }
    }

    /**
     * @param string|null $value
     * @return string|null
     */
    private function normalize(?string $value): ?string
    {
        $trimmed = trim((string)$value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
