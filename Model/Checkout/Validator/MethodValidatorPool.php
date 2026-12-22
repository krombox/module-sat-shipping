<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Checkout\Validator;

use Magento\Framework\Exception\LocalizedException;

class MethodValidatorPool
{
    /**
     * @var array<string, ShippingInformationValidatorInterface>
     */
    private readonly array $validators;

    /**
     * @param array<string, ShippingInformationValidatorInterface> $validators
     * @throws \InvalidArgumentException
     */
    public function __construct(array $validators = [])
    {
        foreach ($validators as $methodCode => $validator) {
            if (!$validator instanceof ShippingInformationValidatorInterface) {
                throw new \InvalidArgumentException(
                    sprintf(
                        'Validator for method "%s" must implement %s, got %s.',
                        (string)$methodCode,
                        ShippingInformationValidatorInterface::class,
                        get_debug_type($validator)
                    )
                );
            }
        }

        $this->validators = $validators;
    }

    /**
     * @param string $methodCode
     * @return bool
     */
    public function has(string $methodCode): bool
    {
        return isset($this->validators[$methodCode]);
    }

    /**
     * @param string $methodCode
     * @return ShippingInformationValidatorInterface
     * @throws LocalizedException
     */
    public function get(string $methodCode): ShippingInformationValidatorInterface
    {
        if (!$this->has($methodCode)) {
            throw new LocalizedException(__('Unsupported SAT Shipping method "%1".', $methodCode));
        }

        return $this->validators[$methodCode];
    }
}
