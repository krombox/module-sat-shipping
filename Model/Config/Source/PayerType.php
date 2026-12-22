<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Config\Source;

use Krombox\SatShipping\Model\PayerType as PayerTypeEnum;
use Magento\Framework\Data\OptionSourceInterface;

class PayerType implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return array_map(
            static fn (PayerTypeEnum $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ],
            PayerTypeEnum::cases()
        );
    }
}
