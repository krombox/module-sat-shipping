<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Rate;

use Krombox\SatShipping\Api\CargoUnitResolverInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterfaceFactory;
use Krombox\SatShipping\Model\Converter\WeightConverter;
use Krombox\SatShipping\Model\Resolver\ShippingDetailsResolver;
use Krombox\SatShipping\Service\CityResolver;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Item\AbstractItem;

class RateContextFactory
{
    /**
     * @param WeightConverter $weightConverter
     * @param ShippingDetailsResolver $shippingDetailsResolver
     * @param CityResolver $cityResolver
     * @param ShippingDetailsInterfaceFactory $shippingDetailsFactory
     * @param CargoUnitResolverInterface $cargoUnitResolver
     */
    public function __construct(
        private readonly WeightConverter $weightConverter,
        private readonly ShippingDetailsResolver $shippingDetailsResolver,
        private readonly CityResolver $cityResolver,
        private readonly ShippingDetailsInterfaceFactory $shippingDetailsFactory,
        private readonly CargoUnitResolverInterface $cargoUnitResolver
    ) {
    }

    /**
     * @param RateRequest $request
     * @return RateContext
     */
    public function create(RateRequest $request): RateContext
    {
        $storeId = $request->getStoreId() !== null ? (int)$request->getStoreId() : null;

        return new RateContext(
            storeId: $storeId,
            destCountryId: (string)$request->getDestCountryId(),
            weight: $this->weightConverter->toKg((float)$request->getPackageWeight(), $storeId),
            packageValue: (float)$request->getPackageValue(),
            packageValueWithDiscount: (float)$request->getPackageValueWithDiscount(),
            shippingDetails: $this->resolveShippingDetails($request),
            cargoUnits: $this->cargoUnitResolver->resolve($request, $storeId)
        );
    }

    /**
     * @param RateRequest $request
     * @return ShippingDetailsInterface|null
     */
    private function resolveShippingDetails(RateRequest $request): ?ShippingDetailsInterface
    {
        $fromQuote = $this->resolveFromQuote($request);
        if ($fromQuote !== null) {
            return $fromQuote;
        }

        $cityRef = $this->cityResolver->resolve(
            (string)$request->getDestCity(),
            (string)$request->getDestRegionCode()
        );
        if ($cityRef === null) {
            return null;
        }

        return $this->shippingDetailsFactory->create()
            ->setCityRef($cityRef);
    }

    /**
     * @param RateRequest $request
     * @return ShippingDetailsInterface|null
     */
    private function resolveFromQuote(RateRequest $request): ?ShippingDetailsInterface
    {
        try {
            $quote = $this->resolveQuoteFromItems($request);

            return $this->shippingDetailsResolver->resolve($quote);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param RateRequest $request
     * @return Quote|null
     */
    private function resolveQuoteFromItems(RateRequest $request): ?Quote
    {
        $allItems = $request->getAllItems();

        if (!is_array($allItems) || $allItems === []) {
            return null;
        }

        foreach ($allItems as $item) {
            if (!$item instanceof AbstractItem) {
                continue;
            }

            $quote = $item->getQuote();
            if ($quote instanceof Quote) {
                return $quote;
            }
        }

        return null;
    }
}
