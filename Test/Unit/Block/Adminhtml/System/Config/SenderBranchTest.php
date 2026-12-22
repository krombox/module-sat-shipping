<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Block\Adminhtml\System\Config;

use Krombox\SatShipping\Block\Adminhtml\System\Config\SenderBranch;
use Krombox\SatShipping\Service\BranchOptionsProvider;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

class SenderBranchTest extends TestCase
{
    private BranchOptionsProvider&MockObject $branchOptionsProvider;
    private ScopeConfigInterface&MockObject $scopeConfig;
    private UrlInterface&MockObject $urlBuilder;
    private SenderBranch $block;

    protected function setUp(): void
    {
        $this->branchOptionsProvider = $this->createMock(BranchOptionsProvider::class);
        $this->scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $this->urlBuilder = $this->createMock(UrlInterface::class);
        $this->urlBuilder->method('getBaseUrl')
            ->with(['_type' => UrlInterface::URL_TYPE_WEB])
            ->willReturn('https://store.example.com/shop/');
        $this->block = (new ReflectionClass(SenderBranch::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(SenderBranch::class, 'branchOptionsProvider'))
            ->setValue($this->block, $this->branchOptionsProvider);
        (new ReflectionProperty(SenderBranch::class, '_scopeConfig'))
            ->setValue($this->block, $this->scopeConfig);
        (new ReflectionProperty(SenderBranch::class, '_urlBuilder'))
            ->setValue($this->block, $this->urlBuilder);
    }

    public function testGetJsLayoutPreloadsBranchesForConfiguredSenderCity(): void
    {
        $branchElement = $this->getMockBuilder(AbstractElement::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getHtmlId', 'getData'])
            ->addMethods(['getValue'])
            ->getMock();

        $branchElement->method('getHtmlId')->willReturn('carriers_satshipping_sender_branch');
        $branchElement->method('getValue')->willReturn(' branch-1 ');
        $branchElement->method('getData')->willReturnMap([
            ['scope', null, 'websites'],
            ['scope_id', null, 2],
            ['disabled', null, false],
        ]);

        (new ReflectionProperty(SenderBranch::class, 'element'))->setValue($this->block, $branchElement);

        $this->scopeConfig->expects($this->once())
            ->method('getValue')
            ->with('carriers/satshipping/sender_city', 'websites', 2)
            ->willReturn(' city-kyiv ');

        $this->branchOptionsProvider->expects($this->once())
            ->method('getByCityRef')
            ->with('city-kyiv')
            ->willReturn([
                [
                    'ref' => 'branch-1',
                    'description' => 'Київ № 1',
                    'address' => 'вул. Гродненська, 32',
                ],
                [
                    'ref' => 'branch-2',
                    'description' => 'Київ № 2',
                    'address' => '',
                ],
            ]);

        $decoded = json_decode($this->block->getJsLayout(), true, 512, JSON_THROW_ON_ERROR);
        $component = $decoded['*']['Magento_Ui/js/core/app']['components']['carriers_satshipping_sender_branch_ui'];

        $this->assertSame('Krombox_SatShipping/js/sender-branch', $component['component']);
        $this->assertSame('carriers_satshipping_sender_branch', $component['inputId']);
        $this->assertSame('carriers_satshipping_sender_city', $component['cityInputId']);
        $this->assertSame('branch-1', $component['value']);
        $this->assertFalse($component['disabled']);
        $this->assertSame(
            'https://store.example.com/shop/rest/V1/satshipping/cities/:cityRef/branches',
            $component['branchesUrl']
        );
        $this->assertSame(
            [
                ['value' => 'branch-1', 'label' => 'Київ № 1 — вул. Гродненська, 32'],
                ['value' => 'branch-2', 'label' => 'Київ № 2'],
            ],
            $component['options']
        );
    }
}
