<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Block\Adminhtml\System\Config;

use Krombox\SatShipping\Service\BranchOptionsProvider;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\UrlInterface;

class SenderBranch extends Field
{
    private const BRANCHES_PATH = 'rest/V1/satshipping/cities/:cityRef/branches';
    private const SENDER_CITY_CONFIG_PATH = 'carriers/satshipping/sender_city';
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
     * @param BranchOptionsProvider $branchOptionsProvider
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly BranchOptionsProvider $branchOptionsProvider,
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
        $cityInputId = (string)preg_replace('/_branch$/', '_city', $inputId);
        $scope = (string)($this->element?->getData('scope') ?: ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        $scopeId = $this->element?->getData('scope_id');
        $cityRef = trim((string)$this->_scopeConfig->getValue(
            self::SENDER_CITY_CONFIG_PATH,
            $scope,
            $scopeId !== '' ? $scopeId : null
        ));
        $initialValue = trim((string)$this->element?->getValue());

        $options = array_map(
            static function (array $branch): array {
                $address = trim((string)($branch['address'] ?? ''));

                return [
                    'value' => (string)($branch['ref'] ?? ''),
                    'label' => (string)($branch['description'] ?? '') . ($address !== '' ? ' — ' . $address : ''),
                ];
            },
            $this->branchOptionsProvider->getByCityRef($cityRef !== '' ? $cityRef : null)
        );

        $config = [
            '*' => [
                'Magento_Ui/js/core/app' => [
                    'components' => [
                        $this->getComponentScope() => [
                            'component' => 'Krombox_SatShipping/js/sender-branch',
                            'inputId' => $inputId,
                            'cityInputId' => $cityInputId,
                            'value' => $initialValue,
                            'disabled' => (bool)$this->element?->getData('disabled'),
                            'options' => $options,
                            'branchesUrl' => $this->buildRestUrl(self::BRANCHES_PATH),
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
