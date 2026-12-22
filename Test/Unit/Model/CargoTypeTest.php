<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model;

use Krombox\SatShipping\Model\CargoType;
use Magento\Framework\Phrase;
use PHPUnit\Framework\TestCase;

class CargoTypeTest extends TestCase
{
    public function testLabelReturnsBackingValue(): void
    {
        $this->assertSame('Базовый', CargoType::PARCEL->label());
        $this->assertSame('Документы', CargoType::DOCUMENTS->label());
    }

    public function testIsCustomizableReturnsTrueOnlyForParcel(): void
    {
        foreach (CargoType::cases() as $case) {
            if ($case === CargoType::PARCEL) {
                $this->assertTrue($case->isCustomizable());
            } else {
                $this->assertFalse($case->isCustomizable());
            }
        }
    }

    public function testSupportedCasesAndCustomizableValues(): void
    {
        $this->assertSame([CargoType::PARCEL], CargoType::supportedCases());
        $this->assertSame([CargoType::PARCEL->value], CargoType::customizableValues());
    }

    public function testToArrayReturnsAllCasesByDefault(): void
    {
        $result = CargoType::toArray();

        $this->assertCount(count(CargoType::cases()), $result);
        $this->assertInstanceOf(Phrase::class, $result[CargoType::PARCEL->value]);
        $this->assertSame(CargoType::PARCEL->value, (string)$result[CargoType::PARCEL->value]);
    }

    public function testToArrayReturnsOnlySpecifiedCases(): void
    {
        $result = CargoType::toArray([CargoType::PARCEL, CargoType::DOCUMENTS]);

        $this->assertSame([CargoType::PARCEL->value, CargoType::DOCUMENTS->value], array_keys($result));
        $this->assertInstanceOf(Phrase::class, $result[CargoType::DOCUMENTS->value]);
        $this->assertSame(CargoType::DOCUMENTS->value, (string)$result[CargoType::DOCUMENTS->value]);
    }
}
