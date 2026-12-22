<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model;

enum CargoType: string
{
    case PARCEL = 'Базовый';
    case DOCUMENTS = 'Документы';
    case PALLET_EURO = 'ПаллетаЕвро';
    case PALLET_FIN = 'ПаллетаФин';
    case PALLET_USA = 'ПаллетаАмер';
    case HALF_PALLET = 'Полупалета';
    case CAR_TIRE_R10_14 = 'лКолеса10';
    case CAR_TIRE_R15_16 = 'лКолеса15';
    case CAR_TIRE_R17 = 'лКолеса17';
    case CAR_TIRE_R17_5_19 = 'лКолеса18';
    case CAR_TIRE_R19_5_22 = 'лКолеса19';
    case TRUCK_TIRE_R15 = 'гКолеса15';
    case TRUCK_TIRE_R16_17 = 'гКолеса16';
    case TRUCK_TIRE_R17_5 = 'гКолеса17';
    case TRUCK_TIRE_R18_19 = 'гКолеса18';
    case TRUCK_TIRE_R19_5 = 'гКолеса19';
    case TRUCK_TIRE_R20 = 'гКолеса20';
    case TRUCK_TIRE_R21_22 = 'гКолеса21';
    case TRUCK_TIRE_R22_5 = 'гКолеса22_5';
    case TRUCK_TIRE_OVER_R22_5 = 'гКолеса23';

    /**
     * @return string
     */
    public function label(): string
    {
        return $this->value;
    }

    /**
     * @return bool
     */
    public function isCustomizable(): bool
    {
        return $this === self::PARCEL;
    }

    /**
     * @return self[]
     */
    public static function supportedCases(): array
    {
        return [
            self::PARCEL,
        ];
    }

    /**
     * @param self[]|null $cases
     * @return array<string, \Magento\Framework\Phrase>
     */
    public static function toArray(?array $cases = null): array
    {
        $result = [];
        foreach ($cases ?? self::cases() as $case) {
            $result[$case->value] = __($case->label());
        }

        return $result;
    }

    /**
     * @return string[]
     */
    public static function customizableValues(): array
    {
        $values = [];
        foreach (self::cases() as $case) {
            if ($case->isCustomizable()) {
                $values[] = $case->value;
            }
        }

        return $values;
    }
}
