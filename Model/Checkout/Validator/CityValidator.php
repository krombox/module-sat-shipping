<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Checkout\Validator;

use Krombox\SatShipping\Api\CityRepositoryInterface;
use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Framework\Validation\ValidationResult;
use Magento\Framework\Validation\ValidationResultFactory;

class CityValidator implements ShippingInformationValidatorInterface
{
    /**
     * @param CityRepositoryInterface $cityRepository
     * @param ValidationResultFactory $validationResultFactory
     */
    public function __construct(
        private readonly CityRepositoryInterface $cityRepository,
        private readonly ValidationResultFactory $validationResultFactory
    ) {
    }

    /**
     * @inheritdoc
     */
    public function validate(ShippingInformationData $data): ValidationResult
    {
        $error = $this->resolveError($data);

        return $this->validationResultFactory->create(['errors' => $error !== null ? [$error] : []]);
    }

    /**
     * @param ShippingInformationData $data
     * @return Phrase|null
     */
    private function resolveError(ShippingInformationData $data): ?Phrase
    {
        if ($data->getCityRef() === '') {
            return __('Please select a SAT Shipping city for the chosen shipping method.');
        }

        try {
            $city = $this->cityRepository->getByRef($data->getCityRef());
        } catch (NoSuchEntityException) {
            return __('The selected SAT Shipping city is not valid.');
        }

        if (!$city->getIsActive()) {
            return __('The selected SAT Shipping city is no longer available.');
        }

        return $this->validateServiceAvailability($city, $data->getMethodCode());
    }

    /**
     * @param CityInterface $city
     * @param string $methodCode
     * @return Phrase|null
     */
    private function validateServiceAvailability(CityInterface $city, string $methodCode): ?Phrase
    {
        return match ($methodCode) {
            SatShipping::METHOD_BRANCH => !$city->getHasBranch()
                ? __('SAT Shipping branch pickup is not available for the selected city.')
                : null,
            SatShipping::METHOD_DOORS => !$city->getHasDoorDelivery()
                ? __('SAT Shipping to door is not available for the selected city.')
                : null,
            default => null,
        };
    }
}
