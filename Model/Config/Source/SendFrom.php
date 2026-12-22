<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class SendFrom implements OptionSourceInterface
{
    public const BRANCH = 'branch';
    public const DOORS = 'doors';

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::BRANCH, 'label' => __('Branch')],
            ['value' => self::DOORS, 'label' => __('Door Delivery')],
        ];
    }
}
