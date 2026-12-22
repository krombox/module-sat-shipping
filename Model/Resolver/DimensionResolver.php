<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Resolver;

use Krombox\SatShipping\Model\Data\DimensionAttributes;
use Krombox\SatShipping\Model\Data\Dimensions;
use Krombox\SatShipping\Model\Data\DimensionsFactory;
use Magento\Framework\DataObject;

class DimensionResolver
{
    /**
     * @param DimensionsFactory $dimensionsFactory
     */
    public function __construct(
        private readonly DimensionsFactory $dimensionsFactory
    ) {
    }

    /**
     * @param DataObject $product
     * @param DimensionAttributes $attributes
     * @return Dimensions|null
     */
    public function resolve(DataObject $product, DimensionAttributes $attributes): ?Dimensions
    {
        $values = [];
        foreach ($attributes->toArray() as $field => $code) {
            $value = $this->parseDimension($product->getData($code));

            // SAT ignores partial dimensions; attach only when all three are present
            if ($value === null) {
                return null;
            }

            $values[$field] = $value;
        }

        return $this->dimensionsFactory->create($values);
    }

    /**
     * @param mixed $value
     * @return float|null
     */
    private function parseDimension(mixed $value): ?float
    {
        if (!is_numeric($value)) {
            return null;
        }

        $float = (float)$value;

        return $float > 0 ? $float : null;
    }
}
