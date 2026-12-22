<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Checkout;

use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodPool;
use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Checkout\Handler\MethodHandlerPool;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Krombox\SatShipping\Model\Quote\AddressUpdater;
use Krombox\SatShipping\Model\Resolver\PayerTypeResolver;
use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;

class ShippingInformationProcessor
{
    /**
     * @param CartRepositoryInterface $cartRepository
     * @param ShippingInformationExtractor $shippingInformationExtractor
     * @param MethodHandlerPool $methodHandlerPool
     * @param AddressUpdater $addressUpdater
     * @param DeliveryMethodPool $methodPool
     * @param PayerTypeResolver $payerTypeResolver
     */
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly ShippingInformationExtractor $shippingInformationExtractor,
        private readonly MethodHandlerPool $methodHandlerPool,
        private readonly AddressUpdater $addressUpdater,
        private readonly DeliveryMethodPool $methodPool,
        private readonly PayerTypeResolver $payerTypeResolver
    ) {
    }

    /**
     * @param int $cartId
     * @param ShippingInformationInterface $addressInformation
     * @return void
     * @throws LocalizedException
     */
    public function process(int $cartId, ShippingInformationInterface $addressInformation): void
    {
        /** @var Quote $quote */
        $quote = $this->cartRepository->getActive($cartId);

        if ($addressInformation->getShippingCarrierCode() !== SatShipping::CARRIER_CODE) {
            $this->addressUpdater->reset($quote->getShippingAddress());
            return;
        }

        $shippingInformationData = $this->shippingInformationExtractor->extract($addressInformation);
        $methodCode = $shippingInformationData->getMethodCode();
        $shippingDetails = $this->methodHandlerPool
            ->get($methodCode)
            ->handle($shippingInformationData);
        $shippingAddress = $addressInformation->getShippingAddress();
        $this->addressUpdater->update($shippingAddress, $shippingDetails);

        // Snapshot payer type at checkout so later Admin config changes do not alter already-placed orders
        $payerType = $this->payerTypeResolver->resolve(
            $this->methodPool->get($methodCode),
            (float)$quote->getBaseSubtotalWithDiscount(),
            (int)$quote->getStoreId()
        );
        $shippingAddress->setData(CustomAttributeList::ATTRIBUTE_SATSHIPPING_PAYER_TYPE, $payerType->value);
    }
}
