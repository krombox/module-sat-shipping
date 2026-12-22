<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Plugin\Quote;

use Krombox\SatShipping\Model\Config;
use Magento\Quote\Model\Quote\Config as QuoteConfig;

class AddDimensionAttributes
{
    /**
     * @param Config $config
     */
    public function __construct(
        private readonly Config $config
    ) {
    }

    /**
     * @param QuoteConfig $subject
     * @param string[] $result
     * @return string[]
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetProductAttributes(QuoteConfig $subject, array $result): array
    {
        $attributes = $this->config->getDimensionAttributes();
        if ($attributes === null) {
            return $result;
        }

        return array_values(array_unique(array_merge(
            $result,
            array_values($attributes->toArray())
        )));
    }
}
