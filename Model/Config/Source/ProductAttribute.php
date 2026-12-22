<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Config\Source;

use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

class ProductAttribute implements OptionSourceInterface
{
    /**
     * @var array<int, array{value: string, label: mixed}>|null
     */
    private ?array $options = null;

    /**
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        private readonly CollectionFactory $collectionFactory
    ) {
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        if ($this->options !== null) {
            return $this->options;
        }

        $collection = $this->collectionFactory->create()
            ->addFieldToFilter('frontend_input', ['in' => ['text', 'weight']])
            ->addFieldToFilter('backend_type', ['in' => ['decimal', 'int', 'varchar']])
            ->setOrder('frontend_label', 'ASC');

        $options = [
            ['value' => '', 'label' => __('-- Not Used --')],
        ];

        foreach ($collection as $attribute) {
            $code = (string)$attribute->getAttributeCode();
            $label = (string)$attribute->getFrontendLabel();
            $options[] = [
                'value' => $code,
                'label' => $label === '' ? $code : sprintf('%s (%s)', $label, $code),
            ];
        }

        return $this->options = $options;
    }
}
