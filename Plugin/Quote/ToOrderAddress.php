<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Plugin\Quote;

use Krombox\SatShipping\Api\CityRepositoryInterface;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodPool;
use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Krombox\SatShipping\Model\Resolver\RegionResolver;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\ToOrderAddress as ToOrderAddressConverter;
use Magento\Sales\Api\Data\OrderAddressInterface;

class ToOrderAddress
{
    /**
     * @param CityRepositoryInterface $cityRepository
     * @param RegionResolver $regionResolver
     * @param DeliveryMethodPool $methodPool
     */
    public function __construct(
        private readonly CityRepositoryInterface $cityRepository,
        private readonly RegionResolver $regionResolver,
        private readonly DeliveryMethodPool $methodPool
    ) {
    }

    /**
     * Copy SAT Shipping fields to the order address.
     *
     * DataObjectHelper::populateWithArray() drops keys without a matching
     * setter method, so the fieldset copy alone cannot persist these columns.
     *
     * @param ToOrderAddressConverter $subject
     * @param OrderAddressInterface $result
     * @param Address $quoteAddress
     * @return OrderAddressInterface
     */
    public function afterConvert(
        ToOrderAddressConverter $subject,
        OrderAddressInterface $result,
        Address $quoteAddress
    ): OrderAddressInterface {
        $methodCode = $this->resolveSatMethodCode((string)$quoteAddress->getShippingMethod());
        if ($quoteAddress->getData('address_type') !== Address::TYPE_SHIPPING || $methodCode === null) {
            return $result;
        }

        foreach (CustomAttributeList::ALL as $code) {
            $value = $quoteAddress->getData($code);

            if ($value !== null) {
                $result->setData($code, $value);
            }
        }

        $this->applySatAddress($result, $quoteAddress, $methodCode);

        return $result;
    }

    /**
     * @param string $shippingMethod
     * @return string|null
     */
    private function resolveSatMethodCode(string $shippingMethod): ?string
    {
        $prefix = SatShipping::CARRIER_CODE . '_';
        if (!str_starts_with($shippingMethod, $prefix)) {
            return null;
        }

        $methodCode = substr($shippingMethod, strlen($prefix));

        return $this->methodPool->has($methodCode) ? $methodCode : null;
    }

    /**
     * @param OrderAddressInterface $orderAddress
     * @param Address $quoteAddress
     * @param string $methodCode
     * @return void
     */
    private function applySatAddress(
        OrderAddressInterface $orderAddress,
        Address $quoteAddress,
        string $methodCode
    ): void {
        $cityRef = (string)$quoteAddress->getData(CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF);
        if ($cityRef === '') {
            return;
        }

        try {
            $city = $this->cityRepository->getByRef($cityRef);
        } catch (NoSuchEntityException) {
            return;
        }

        $cityName = $city->getDescription();
        if ($cityName !== '') {
            $orderAddress->setCity($cityName);
        }

        $street = $methodCode === SatShipping::METHOD_DOORS
            ? (string)$quoteAddress->getData(CustomAttributeList::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS)
            : (string)$quoteAddress->getData(CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_NAME);
        if ($street !== '') {
            $orderAddress->setStreet([$street]);
        }

        $this->applyRegion($orderAddress, $city->getRegion());
        $orderAddress->setPostcode(null);
        $orderAddress->setCustomerAddressId(null);
    }

    /**
     * @param OrderAddressInterface $orderAddress
     * @param string $regionName
     * @return void
     */
    private function applyRegion(OrderAddressInterface $orderAddress, string $regionName): void
    {
        if ($regionName === '') {
            $orderAddress->setRegion(null);
            $orderAddress->setRegionId(null);
            return;
        }

        $countryId = (string)($orderAddress->getCountryId() ?: 'UA');
        $region = $this->regionResolver->resolve($regionName, $countryId);

        if ($region !== null) {
            $orderAddress->setRegionId((int)$region->getId());
            $orderAddress->setRegion($region->getName());
            return;
        }

        $orderAddress->setRegionId(null);
        $orderAddress->setRegion($regionName);
    }
}
