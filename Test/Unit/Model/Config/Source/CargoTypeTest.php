<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Config\Source;

use Krombox\SatShipping\Model\CargoType as CargoTypeEnum;
use Krombox\SatShipping\Model\Config\Source\CargoType;
use Magento\Framework\Phrase;
use PHPUnit\Framework\TestCase;

class CargoTypeTest extends TestCase
{
    public function testToOptionArrayReturnsSupportedCases(): void
    {
        $source = new CargoType();
        $options = $source->toOptionArray();

        $this->assertCount(1, $options);
        $this->assertSame(CargoTypeEnum::PARCEL->value, $options[0]['value']);
        $this->assertInstanceOf(Phrase::class, $options[0]['label']);
        $this->assertSame(CargoTypeEnum::PARCEL->label(), (string)$options[0]['label']);
    }
}
