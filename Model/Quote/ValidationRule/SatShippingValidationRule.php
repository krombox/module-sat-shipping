<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Quote\ValidationRule;

use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Checkout\ShippingInformationDataFactory;
use Krombox\SatShipping\Model\Checkout\Validator\MethodValidatorPool;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Magento\Framework\Validation\ValidationResultFactory;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\ValidationRules\QuoteValidationRuleInterface;

class SatShippingValidationRule implements QuoteValidationRuleInterface
{
    /**
     * @param MethodValidatorPool $validatorPool
     * @param ShippingInformationDataFactory $shippingInformationDataFactory
     * @param ValidationResultFactory $validationResultFactory
     */
    public function __construct(
        private readonly MethodValidatorPool $validatorPool,
        private readonly ShippingInformationDataFactory $shippingInformationDataFactory,
        private readonly ValidationResultFactory $validationResultFactory
    ) {
    }

    /**
     * @inheritdoc
     */
    public function validate(Quote $quote): array
    {
        $validationErrors = [];
        $rate = $this->resolveSatRate($quote);

        if ($rate === null) {
            return [$this->validationResultFactory->create(['errors' => $validationErrors])];
        }

        $methodCode = (string)$rate->getMethod();
        if (!$this->validatorPool->has($methodCode)) {
            $validationErrors[] = __('Unsupported SAT Shipping method "%1".', $methodCode);

            return [$this->validationResultFactory->create(['errors' => $validationErrors])];
        }

        $address = $quote->getShippingAddress();
        $data = $this->shippingInformationDataFactory->create([
            'methodCode' => $methodCode,
            'cityRef' => trim((string)$address->getData(CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF)),
            'branchRef' => trim((string)$address->getData(CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF)),
            'doorAddress' => trim((string)$address->getData(CustomAttributeList::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS)),
        ]);

        return [$this->validatorPool->get($methodCode)->validate($data)];
    }

    /**
     * @param Quote $quote
     * @return Quote\Address\Rate|null
     */
    private function resolveSatRate(Quote $quote): ?Quote\Address\Rate
    {
        if ($quote->isVirtual()) {
            return null;
        }

        $address = $quote->getShippingAddress();
        $shippingMethod = (string)$address->getShippingMethod();
        if ($shippingMethod === '') {
            return null;
        }

        $rate = $address->getShippingRateByCode($shippingMethod);
        if (!$rate || $rate->getCarrier() !== SatShipping::CARRIER_CODE) {
            return null;
        }

        return $rate;
    }
}
