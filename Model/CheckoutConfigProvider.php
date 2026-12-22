<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model;

use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Resolver\ShippingDetailsResolver;
use Krombox\SatShipping\Service\BranchOptionsProvider;
use Krombox\SatShipping\Service\CityOptionsProvider;
use Krombox\SatShipping\Service\CityResolver;
use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Checkout\Model\Session as CheckoutSession;

class CheckoutConfigProvider implements ConfigProviderInterface
{
    /**
     * @param CheckoutSession $checkoutSession
     * @param Config $config
     * @param ShippingDetailsResolver $shippingDetailsResolver
     * @param CityOptionsProvider $cityOptionsProvider
     * @param BranchOptionsProvider $branchOptionsProvider
     * @param CityResolver $cityResolver
     */
    public function __construct(
        private readonly CheckoutSession $checkoutSession,
        private readonly Config $config,
        private readonly ShippingDetailsResolver $shippingDetailsResolver,
        private readonly CityOptionsProvider $cityOptionsProvider,
        private readonly BranchOptionsProvider $branchOptionsProvider,
        private readonly CityResolver $cityResolver
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getConfig(): array
    {
        if (!$this->config->isEnabled()) {
            return [];
        }

        $quote = $this->checkoutSession->getQuote();
        $details = $this->shippingDetailsResolver->resolve($quote);
        $cityRef = $details?->getCityRef();

        if ($cityRef === null) {
            $shippingAddress = $quote->getShippingAddress();
            $cityRef = $this->cityResolver->resolve(
                (string)$shippingAddress->getCity(),
                (string)$shippingAddress->getRegion()
            );
        }

        return [
            'satShipping' => [
                'carrierCode' => SatShipping::CARRIER_CODE,
                'methodBranch' => SatShipping::METHOD_BRANCH,
                'methodDoors' => SatShipping::METHOD_DOORS,
                'cities' => $this->cityOptionsProvider->getInitialCities($cityRef),
                'branches' => $cityRef !== null ? $this->branchOptionsProvider->getByCityRef($cityRef) : [],
                'cityRef' => $cityRef ?? '',
                'branchRef' => $details?->getBranchRef() ?? '',
                'doorAddress' => $details?->getDoorAddress() ?? '',
            ],
        ];
    }
}
