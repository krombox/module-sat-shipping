<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Checkout\Validator;

use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Magento\Framework\Validation\ValidationResult;

interface ShippingInformationValidatorInterface
{
    /**
     * @param ShippingInformationData $data
     * @return ValidationResult
     */
    public function validate(ShippingInformationData $data): ValidationResult;
}
