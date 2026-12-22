<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Checkout\Handler;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterfaceFactory;
use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Krombox\SatShipping\Model\Checkout\Validator\ShippingInformationValidatorInterface;
use Magento\Framework\Exception\LocalizedException;

class BranchMethodHandler implements MethodHandlerInterface
{
    /**
     * @param ShippingInformationValidatorInterface $validator
     * @param ShippingDetailsInterfaceFactory $shippingDetailsFactory
     */
    public function __construct(
        private readonly ShippingInformationValidatorInterface $validator,
        private readonly ShippingDetailsInterfaceFactory $shippingDetailsFactory
    ) {
    }

    /**
     * @inheritdoc
     */
    public function handle(ShippingInformationData $data): ShippingDetailsInterface
    {
        $validationResult = $this->validator->validate($data);
        if (!$validationResult->isValid()) {
            throw new LocalizedException(__(implode(' ', $validationResult->getErrors())));
        }

        return $this->shippingDetailsFactory->create()
            ->setCityRef($data->getCityRef())
            ->setBranchRef($data->getBranchRef())
            ->setDoorAddress(null);
    }
}
