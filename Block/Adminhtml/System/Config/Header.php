<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\Element\Renderer\RendererInterface;

class Header extends Template implements RendererInterface
{
    /**
     * @var string
     */
    protected $_template = 'Krombox_SatShipping::system/config/header.phtml';

    /**
     * @var AbstractElement|null
     */
    private ?AbstractElement $element = null;

    /**
     * @param AbstractElement $element
     * @return string
     */
    public function render(AbstractElement $element): string
    {
        $this->element = $element;

        return $this->toHtml();
    }

    /**
     * @return string
     */
    public function getElementHtmlId(): string
    {
        return (string)$this->element?->getHtmlId();
    }

    /**
     * @return string
     */
    public function getLogoUrl(): string
    {
        return $this->getViewFileUrl('Krombox_SatShipping::images/sat-logo-full.svg');
    }
}
