<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Data;

class DimensionAttributes
{
    /**
     * @param string $length
     * @param string $width
     * @param string $height
     */
    public function __construct(
        public readonly string $length,
        public readonly string $width,
        public readonly string $height
    ) {
    }

    /**
     * @return array{length: string, width: string, height: string}
     */
    public function toArray(): array
    {
        return [
            Dimensions::LENGTH => $this->length,
            Dimensions::WIDTH => $this->width,
            Dimensions::HEIGHT => $this->height,
        ];
    }
}
