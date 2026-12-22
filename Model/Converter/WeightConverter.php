<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Converter;

use Krombox\SatShipping\Model\Config;
use Magento\Directory\Helper\Data as DirectoryHelper;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Measure\Weight;
use Magento\Shipping\Helper\Carrier as ShippingHelperCarrier;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

class WeightConverter
{
    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param ShippingHelperCarrier $carrierHelper
     * @param Config $config
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ShippingHelperCarrier $carrierHelper,
        private readonly Config $config,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param float $weight
     * @param int|null $storeId
     * @return float
     * @throws \Throwable
     */
    public function toKg(float $weight, ?int $storeId = null): float
    {
        if ($weight <= 0) {
            return $this->config->getDefaultWeight($storeId);
        }

        $weightUnit = (string)$this->scopeConfig->getValue(
            DirectoryHelper::XML_PATH_WEIGHT_UNIT,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        $sourceUnit = match ($weightUnit) {
            'kgs' => Weight::KILOGRAM,
            'lbs' => Weight::LBS,
            default => throw new \UnexpectedValueException(
                sprintf('Unsupported Magento weight unit: "%s"', $weightUnit)
            ),
        };

        try {
            return (float)$this->carrierHelper->convertMeasureWeight(
                $weight,
                $sourceUnit,
                Weight::KILOGRAM
            );
        } catch (\Throwable $e) {
            $this->logger->error(
                sprintf('SAT Shipping: weight conversion failed: %s', $e->getMessage())
            );

            throw $e;
        }
    }
}
