<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Checkout\Validator;

use Krombox\SatShipping\Api\BranchRepositoryInterface;
use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Framework\Validation\ValidationResult;
use Magento\Framework\Validation\ValidationResultFactory;

class BranchValidator implements ShippingInformationValidatorInterface
{
    /**
     * @param BranchRepositoryInterface $branchRepository
     * @param ValidationResultFactory $validationResultFactory
     */
    public function __construct(
        private readonly BranchRepositoryInterface $branchRepository,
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
        if ($data->getBranchRef() === '') {
            return __('Please select a SAT Shipping branch for the chosen shipping method.');
        }

        try {
            $branch = $this->branchRepository->getByRef($data->getBranchRef());
        } catch (NoSuchEntityException) {
            return __('The selected SAT Shipping branch is not valid.');
        }

        if (!$branch->getIsActive() || $branch->getCityRef() !== $data->getCityRef()) {
            return __('The selected SAT Shipping branch is not available for the chosen city.');
        }

        return null;
    }
}
