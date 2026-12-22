<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Resolver;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterfaceFactory;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Magento\Framework\Api\AttributeInterface;
use Magento\Framework\DataObject;
use Magento\Quote\Model\Quote;

class ShippingDetailsResolver
{
    /**
     * @param ShippingDetailsInterfaceFactory $shippingDetailsFactory
     */
    public function __construct(
        private readonly ShippingDetailsInterfaceFactory $shippingDetailsFactory
    ) {
    }

    /**
     * Resolve SAT Shipping details from the quote shipping address.
     *
     * @param Quote|null $quote
     * @return ShippingDetailsInterface|null
     */
    public function resolve(?Quote $quote): ?ShippingDetailsInterface
    {
        if (!$quote) {
            return null;
        }

        return $this->getFromQuote($quote);
    }

    /**
     * @param DataObject $address
     * @return ShippingDetailsInterface|null
     */
    public function resolveFromAddress(DataObject $address): ?ShippingDetailsInterface
    {
        $cityRef = $this->readAttribute($address, CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF);
        if ($cityRef === null) {
            return null;
        }

        return $this->createDetails(
            $cityRef,
            $this->readAttribute($address, CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF),
            $this->readAttribute($address, CustomAttributeList::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS)
        );
    }

    /**
     * @param Quote $quote
     * @return ShippingDetailsInterface|null
     */
    private function getFromQuote(Quote $quote): ?ShippingDetailsInterface
    {
        if (!$quote->getId()) {
            return null;
        }

        $address = $quote->getShippingAddress();
        if (!$address) {
            return null;
        }

        return $this->resolveFromAddress($address);
    }

    /**
     * @param string $cityRef
     * @param string|null $branchRef
     * @param string|null $doorAddress
     * @return ShippingDetailsInterface
     */
    private function createDetails(string $cityRef, ?string $branchRef, ?string $doorAddress): ShippingDetailsInterface
    {
        return $this->shippingDetailsFactory->create()
            ->setCityRef($cityRef)
            ->setBranchRef($branchRef)
            ->setDoorAddress($doorAddress);
    }

    /**
     * @param DataObject $address
     * @param string $code
     * @return string|null
     */
    private function readAttribute(DataObject $address, string $code): ?string
    {
        $value = $address->getData($code);
        if ($value instanceof AttributeInterface) {
            $value = $value->getValue();
        }

        $trimmed = trim((string)$value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
