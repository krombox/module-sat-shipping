<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Config;

use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\Config\Source\CalculationMode;

class MethodConfig
{
    /**
     * @param Config $config
     * @param string $code
     * @param string $defaultTitle
     */
    public function __construct(
        private readonly Config $config,
        private readonly string $code,
        private readonly string $defaultTitle
    ) {
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->config->isSetFlag($this->code . '_enabled', $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getTitle(?int $storeId = null): string
    {
        $title = (string)$this->config->getValue($this->code . '_title', $storeId);

        return $title !== '' ? $title : (string)__($this->defaultTitle);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCalculationMode(?int $storeId = null): string
    {
        $mode = (string)$this->config->getValue($this->code . '_calculation_mode', $storeId);

        return $mode !== '' ? $mode : CalculationMode::DYNAMIC;
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function isDynamic(?int $storeId = null): bool
    {
        return $this->getCalculationMode($storeId) === CalculationMode::DYNAMIC;
    }

    /**
     * @param int|null $storeId
     * @return float
     */
    public function getFixedPrice(?int $storeId = null): float
    {
        return (float)$this->config->getValue($this->code . '_fixed_price', $storeId);
    }

    /**
     * @param int|null $storeId
     * @return float|null
     */
    public function getFreeShippingThreshold(?int $storeId = null): ?float
    {
        $value = $this->config->getValue($this->code . '_free_shipping_threshold', $storeId);
        if ($value === null || $value === '') {
            return null;
        }

        $threshold = (float)$value;

        return $threshold > 0 ? $threshold : null;
    }
}
