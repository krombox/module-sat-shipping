<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Response;

use Krombox\SatShipping\Api\Data\Response\CalculationResponseInterface;

class CalculationResponse implements CalculationResponseInterface
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        private readonly array $data = []
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getCost(): ?float
    {
        $cost = $this->data['cost'] ?? null;

        return $cost !== null ? (float)$cost : null;
    }

    /**
     * @inheritdoc
     */
    public function getRawData(): array
    {
        return $this->data;
    }
}
