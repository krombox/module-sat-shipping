<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Block\Adminhtml\System\Config;

use Krombox\SatShipping\Service\CityOptionsProvider;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\UrlInterface;

class SenderCity extends Field
{
    private const CITIES_PATH = 'rest/V1/satshipping/cities';
    private const JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE;

    /**
     * @var string
     */
    protected $_template = 'Krombox_SatShipping::system/config/ui-select.phtml';

    /**
     * @var AbstractElement|null
     */
    private ?AbstractElement $element = null;

    /**
     * @param Context $context
     * @param CityOptionsProvider $cityOptionsProvider
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly CityOptionsProvider $cityOptionsProvider,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _getElementHtml(AbstractElement $element): string
    {
        $this->element = $element;

        return $this->toHtml();
    }

    /**
     * @return AbstractElement|null
     */
    public function getElement(): ?AbstractElement
    {
        return $this->element;
    }

    /**
     * @return string
     */
    public function getComponentScope(): string
    {
        return (string)$this->element?->getHtmlId() . '_ui';
    }

    /**
     * @inheritdoc
     */
    public function getJsLayout(): string
    {
        $inputId = (string)$this->element?->getHtmlId();
        $initialValue = trim((string)$this->element?->getValue());
        $options = array_map(
            static function (array $city): array {
                $region = trim((string)($city['region'] ?? ''));

                return [
                    'value' => (string)($city['ref'] ?? ''),
                    'label' => (string)($city['description'] ?? '') . ($region !== '' ? ', ' . $region : ''),
                ];
            },
            $this->cityOptionsProvider->getInitialCities($initialValue !== '' ? $initialValue : null)
        );

        $config = [
            '*' => [
                'Magento_Ui/js/core/app' => [
                    'components' => [
                        $this->getComponentScope() => [
                            'component' => 'Krombox_SatShipping/js/sender-city',
                            'inputId' => $inputId,
                            'value' => $initialValue,
                            'disabled' => (bool)$this->element?->getData('disabled'),
                            'options' => $options,
                            'citiesUrl' => $this->buildRestUrl(self::CITIES_PATH),
                        ],
                    ],
                ],
            ],
        ];

        return (string)json_encode($config, self::JSON_FLAGS);
    }

    /**
     * @param string $path
     * @return string
     */
    private function buildRestUrl(string $path): string
    {
        return rtrim(
            (string)$this->_urlBuilder->getBaseUrl(['_type' => UrlInterface::URL_TYPE_WEB]),
            '/'
        ) . '/' . ltrim($path, '/');
    }
}
