<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Request;

use Krombox\SatShipping\Api\Data\Request\CargoUnitInterface;

class CargoUnit implements CargoUnitInterface
{
    /**
     * @param float $weight kilograms
     * @param float $declaredCost
     * @param string $cargoType
     * @param string|null $description
     * @param float|null $length
     * @param float|null $width
     * @param float|null $height
     */
    public function __construct(
        private readonly float $weight,
        private readonly float $declaredCost,
        private readonly string $cargoType,
        private readonly ?string $description = null,
        private readonly ?float $length = null,
        private readonly ?float $width = null,
        private readonly ?float $height = null
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getWeight(): float
    {
        return $this->weight;
    }

    /**
     * @inheritdoc
     */
    public function getDeclaredCost(): float
    {
        return $this->declaredCost;
    }

    /**
     * @inheritdoc
     */
    public function getCargoType(): string
    {
        return $this->cargoType;
    }

    /**
     * @inheritdoc
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * @inheritdoc
     */
    public function getLength(): ?float
    {
        return $this->length;
    }

    /**
     * @inheritdoc
     */
    public function getWidth(): ?float
    {
        return $this->width;
    }

    /**
     * @inheritdoc
     */
    public function getHeight(): ?float
    {
        return $this->height;
    }
}
