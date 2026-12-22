<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Plugin\Quote;

use Krombox\SatShipping\Model\Checkout\ShippingInformationProcessor;
use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Checkout\Api\ShippingInformationManagementInterface;
use Magento\Framework\Exception\LocalizedException;

class ApplySatShippingAddress
{
    /**
     * @param ShippingInformationProcessor $shippingInformationProcessor
     */
    public function __construct(
        private readonly ShippingInformationProcessor $shippingInformationProcessor
    ) {
    }

    /**
     * @param ShippingInformationManagementInterface $subject
     * @param int|string $cartId
     * @param ShippingInformationInterface $addressInformation
     * @return void
     * @throws LocalizedException
     */
    public function beforeSaveAddressInformation(
        ShippingInformationManagementInterface $subject,
        $cartId,
        ShippingInformationInterface $addressInformation
    ): void {
        $this->shippingInformationProcessor->process((int)$cartId, $addressInformation);
    }
}
