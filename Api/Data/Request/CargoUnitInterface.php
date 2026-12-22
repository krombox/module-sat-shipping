<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data\Request;

interface CargoUnitInterface
{
    /**
     * Weight in kilograms
     *
     * @return float
     */
    public function getWeight(): float;

    /**
     * @return float
     */
    public function getDeclaredCost(): float;

    /**
     * @return string
     */
    public function getCargoType(): string;

    /**
     * @return string|null
     */
    public function getDescription(): ?string;

    /**
     * @return float|null
     */
    public function getLength(): ?float;

    /**
     * @return float|null
     */
    public function getWidth(): ?float;

    /**
     * @return float|null
     */
    public function getHeight(): ?float;
}
