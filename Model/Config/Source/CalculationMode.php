<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class CalculationMode implements OptionSourceInterface
{
    public const DYNAMIC = 'dynamic';
    public const FIXED = 'fixed';

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::DYNAMIC, 'label' => __('Dynamic (SAT API)')],
            ['value' => self::FIXED, 'label' => __('Fixed Price')],
        ];
    }
}
