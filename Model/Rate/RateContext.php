<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Rate;

use Krombox\SatShipping\Api\Data\Request\CargoUnitInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;

class RateContext
{
    /**
     * @param int|null $storeId
     * @param string $destCountryId
     * @param float $weight kilograms
     * @param float $packageValue
     * @param float $packageValueWithDiscount
     * @param ShippingDetailsInterface|null $shippingDetails
     * @param CargoUnitInterface[] $cargoUnits
     */
    public function __construct(
        public readonly ?int $storeId,
        public readonly string $destCountryId,
        public readonly float $weight,
        public readonly float $packageValue,
        public readonly float $packageValueWithDiscount,
        public readonly ?ShippingDetailsInterface $shippingDetails,
        public readonly array $cargoUnits = []
    ) {
    }
}
