<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Checkout;

use Magento\Checkout\Api\Data\ShippingInformationInterface;

class ShippingInformationExtractor
{
    /**
     * @param ShippingInformationDataFactory $shippingInformationDataFactory
     */
    public function __construct(
        private readonly ShippingInformationDataFactory $shippingInformationDataFactory
    ) {
    }

    /**
     * @param ShippingInformationInterface $addressInformation
     * @return ShippingInformationData
     */
    public function extract(ShippingInformationInterface $addressInformation): ShippingInformationData
    {
        $extensionAttributes = $addressInformation->getShippingAddress()?->getExtensionAttributes();

        return $this->shippingInformationDataFactory->create([
            'methodCode' => $this->normalize($addressInformation->getShippingMethodCode()),
            'cityRef' => $this->normalize($extensionAttributes?->getSatshippingCityRef()),
            'branchRef' => $this->normalize($extensionAttributes?->getSatshippingBranchRef()),
            'doorAddress' => $this->normalize($extensionAttributes?->getSatshippingDoorAddress()),
        ]);
    }

    /**
     * @param string|null $value
     * @return string
     */
    private function normalize(?string $value): string
    {
        return trim((string)$value);
    }
}
