<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Data;

class Dimensions
{
    public const LENGTH = 'length';
    public const WIDTH = 'width';
    public const HEIGHT = 'height';
    public const FIELDS = [self::LENGTH, self::WIDTH, self::HEIGHT];

    /**
     * @param float $length
     * @param float $width
     * @param float $height
     */
    public function __construct(
        public readonly float $length,
        public readonly float $width,
        public readonly float $height
    ) {
    }
}
