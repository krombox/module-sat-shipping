<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Block\Adminhtml\System\Config;

use Krombox\SatShipping\Block\Adminhtml\System\Config\SenderCity;
use Krombox\SatShipping\Service\CityOptionsProvider;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

class SenderCityTest extends TestCase
{
    private CityOptionsProvider&MockObject $cityOptionsProvider;
    private UrlInterface&MockObject $urlBuilder;
    private SenderCity $block;

    protected function setUp(): void
    {
        $this->cityOptionsProvider = $this->createMock(CityOptionsProvider::class);
        $this->urlBuilder = $this->createMock(UrlInterface::class);
        $this->urlBuilder->method('getBaseUrl')
            ->with(['_type' => UrlInterface::URL_TYPE_WEB])
            ->willReturn('https://store.example.com/shop/');
        $this->block = (new ReflectionClass(SenderCity::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(SenderCity::class, 'cityOptionsProvider'))
            ->setValue($this->block, $this->cityOptionsProvider);
        (new ReflectionProperty(SenderCity::class, '_urlBuilder'))
            ->setValue($this->block, $this->urlBuilder);
    }

    public function testGetJsLayoutIncludesSavedValueAndFormattedOptions(): void
    {
        $element = $this->getMockBuilder(AbstractElement::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getHtmlId', 'getData'])
            ->addMethods(['getValue'])
            ->getMock();

        $element->method('getHtmlId')->willReturn('carriers_satshipping_sender_city');
        $element->method('getValue')->willReturn(' city-kyiv ');
        $element->method('getData')->with('disabled')->willReturn(true);

        (new ReflectionProperty(SenderCity::class, 'element'))->setValue($this->block, $element);

        $this->cityOptionsProvider->expects($this->once())
            ->method('getInitialCities')
            ->with('city-kyiv')
            ->willReturn([
                [
                    'ref' => 'city-kyiv',
                    'description' => 'Київ',
                    'region' => 'КИЇВСЬКА ОБЛАСТЬ',
                ],
                [
                    'ref' => 'city-lviv',
                    'description' => 'Львів',
                    'region' => '',
                ],
            ]);

        $decoded = json_decode($this->block->getJsLayout(), true, 512, JSON_THROW_ON_ERROR);
        $component = $decoded['*']['Magento_Ui/js/core/app']['components']['carriers_satshipping_sender_city_ui'];

        $this->assertSame('Krombox_SatShipping/js/sender-city', $component['component']);
        $this->assertSame('carriers_satshipping_sender_city', $component['inputId']);
        $this->assertSame('city-kyiv', $component['value']);
        $this->assertTrue($component['disabled']);
        $this->assertSame('https://store.example.com/shop/rest/V1/satshipping/cities', $component['citiesUrl']);
        $this->assertSame(
            [
                ['value' => 'city-kyiv', 'label' => 'Київ, КИЇВСЬКА ОБЛАСТЬ'],
                ['value' => 'city-lviv', 'label' => 'Львів'],
            ],
            $component['options']
        );
    }
}
