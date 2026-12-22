<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Converter;

use Magento\Framework\Measure\Length;
use Magento\Shipping\Helper\Carrier as ShippingHelperCarrier;
use Psr\Log\LoggerInterface;

class LengthConverter
{
    /**
     * @param ShippingHelperCarrier $carrierHelper
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ShippingHelperCarrier $carrierHelper,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param float $value
     * @param string|null $unit
     * @return float
     * @throws \Throwable
     */
    public function toCm(float $value, ?string $unit = null): float
    {
        if ($unit === null || $unit === '' || $unit === Length::CENTIMETER) {
            return $value;
        }

        if ($unit !== Length::INCH) {
            throw new \UnexpectedValueException(
                sprintf('Unsupported Magento dimension unit: "%s"', $unit)
            );
        }

        try {
            return (float)$this->carrierHelper->convertMeasureDimension(
                $value,
                Length::INCH,
                Length::CENTIMETER
            );
        } catch (\Throwable $e) {
            $this->logger->error(
                sprintf('SAT Shipping: dimension conversion failed: %s', $e->getMessage())
            );

            throw $e;
        }
    }
}
