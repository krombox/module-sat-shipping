<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Config\Source;

use Krombox\SatShipping\Model\CargoType as CargoTypeEnum;
use Magento\Framework\Data\OptionSourceInterface;

class CargoType implements OptionSourceInterface
{
    /**
     * @return array<int, array{value: string, label: \Magento\Framework\Phrase}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach (CargoTypeEnum::supportedCases() as $case) {
            $options[] = [
                'value' => $case->value,
                'label' => __($case->label()),
            ];
        }

        return $options;
    }
}
