<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Resolver;

use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodInterface;
use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\PayerType;

class PayerTypeResolver
{
    /**
     * @param Config $config
     */
    public function __construct(
        private readonly Config $config
    ) {
    }

    /**
     * @param DeliveryMethodInterface $method
     * @param float $subtotal
     * @param int|null $storeId
     * @return PayerType
     */
    public function resolve(DeliveryMethodInterface $method, float $subtotal, ?int $storeId = null): PayerType
    {
        $threshold = $method->getConfig()->getFreeShippingThreshold($storeId);
        if ($threshold !== null && $subtotal >= $threshold) {
            return PayerType::SENDER;
        }

        return $this->config->getPayerType($storeId);
    }
}
