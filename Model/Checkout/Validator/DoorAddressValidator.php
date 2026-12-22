<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Checkout\Validator;

use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Magento\Framework\Phrase;
use Magento\Framework\Validation\ValidationResult;
use Magento\Framework\Validation\ValidationResultFactory;

class DoorAddressValidator implements ShippingInformationValidatorInterface
{
    public const MAX_LENGTH = 255;

    /**
     * @param ValidationResultFactory $validationResultFactory
     */
    public function __construct(
        private readonly ValidationResultFactory $validationResultFactory
    ) {
    }

    /**
     * @inheritdoc
     */
    public function validate(ShippingInformationData $data): ValidationResult
    {
        $error = $this->resolveError($data->getDoorAddress());

        return $this->validationResultFactory->create(['errors' => $error !== null ? [$error] : []]);
    }

    /**
     * @param string $doorAddress
     * @return Phrase|null
     */
    private function resolveError(string $doorAddress): ?Phrase
    {
        if ($doorAddress === '') {
            return __('Please enter a SAT Shipping address for the chosen shipping method.');
        }

        if (mb_strlen($doorAddress, 'UTF-8') > self::MAX_LENGTH) {
            return __('SAT Shipping address must not exceed %1 characters.', self::MAX_LENGTH);
        }

        return null;
    }
}
