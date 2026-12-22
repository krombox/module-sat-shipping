<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class LabelSize implements OptionSourceInterface
{
    public const SIZE_100X100 = '100x100';
    public const SIZE_80X60 = '80x60';
    public const SIZE_40X100 = '40x100';

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::SIZE_100X100, 'label' => __('100x100 mm')],
            ['value' => self::SIZE_80X60, 'label' => __('80x60 mm')],
            ['value' => self::SIZE_40X100, 'label' => __('40x100 mm')],
        ];
    }
}
