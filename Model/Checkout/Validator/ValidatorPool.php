<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Checkout\Validator;

use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Magento\Framework\Validation\ValidationResult;
use Magento\Framework\Validation\ValidationResultFactory;

class ValidatorPool implements ShippingInformationValidatorInterface
{
    /**
     * @var ShippingInformationValidatorInterface[]
     */
    private readonly array $validators;

    /**
     * @param ValidationResultFactory $validationResultFactory
     * @param ShippingInformationValidatorInterface[] $validators
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly ValidationResultFactory $validationResultFactory,
        array $validators = []
    ) {
        foreach ($validators as $validator) {
            if (!$validator instanceof ShippingInformationValidatorInterface) {
                throw new \InvalidArgumentException(
                    sprintf(
                        'Validator must implement %s, got %s.',
                        ShippingInformationValidatorInterface::class,
                        get_debug_type($validator)
                    )
                );
            }
        }

        $this->validators = $validators;
    }

    /**
     * @inheritdoc
     */
    public function validate(ShippingInformationData $data): ValidationResult
    {
        $errorGroups = [];
        foreach ($this->validators as $validator) {
            $result = $validator->validate($data);
            if (!$result->isValid()) {
                $errorGroups[] = $result->getErrors();
            }
        }

        $errors = $errorGroups !== [] ? array_merge(...$errorGroups) : [];

        return $this->validationResultFactory->create(['errors' => $errors]);
    }
}
