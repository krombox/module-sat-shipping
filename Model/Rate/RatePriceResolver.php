<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Rate;

use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodInterface;

class RatePriceResolver
{
    /**
     * @param RateCalculator $rateCalculator
     */
    public function __construct(
        private readonly RateCalculator $rateCalculator
    ) {
    }

    /**
     * @param DeliveryMethodInterface $method
     * @param RateContext $context
     * @return float|null
     */
    public function resolve(DeliveryMethodInterface $method, RateContext $context): ?float
    {
        $config = $method->getConfig();
        $threshold = $config->getFreeShippingThreshold($context->storeId);

        if ($threshold !== null && $context->packageValueWithDiscount >= $threshold) {
            return 0.0;
        }

        if (!$config->isDynamic($context->storeId)) {
            return $config->getFixedPrice($context->storeId);
        }

        if ($context->shippingDetails === null || !$method->hasRecipient($context->shippingDetails)) {
            return 0.0;
        }

        return $this->rateCalculator->calculate($method, $context);
    }
}
