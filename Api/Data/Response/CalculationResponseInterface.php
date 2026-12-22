<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data\Response;

interface CalculationResponseInterface
{
    /**
     * @return float|null
     */
    public function getCost(): ?float;

    /**
     * @return array<string, mixed>
     */
    public function getRawData(): array;
}
