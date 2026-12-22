<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Block\Checkout;

use Krombox\SatShipping\Block\Checkout\LayoutProcessor;
use Krombox\SatShipping\Model\Config;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class LayoutProcessorTest extends TestCase
{
    private Config&MockObject $config;
    private LayoutProcessor $processor;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->processor = new LayoutProcessor($this->config);
    }

    public function testProcessReturnsUnchangedLayoutWhenCarrierIsDisabled(): void
    {
        $this->config->method('isEnabled')->willReturn(false);
        $jsLayout = $this->createBaseLayout();

        $this->assertSame($jsLayout, $this->processor->process($jsLayout));
    }

    public function testProcessAddsSatShippingAndSidebarComponentsWhenEnabled(): void
    {
        $this->config->method('isEnabled')->willReturn(true);
        $result = $this->processor->process($this->createBaseLayout());

        $shippingChildren = $result['components']['checkout']['children']['steps']['children']
            ['shipping-step']['children']['shippingAddress']['children'];
        $sidebarChildren = $result['components']['checkout']['children']['sidebar']['children']
            ['shipping-information']['children'];

        $this->assertArrayHasKey('sat_shipping', $shippingChildren);
        $this->assertArrayHasKey('sat_shipping_city', $shippingChildren['sat_shipping']['children']);
        $this->assertArrayHasKey('sat_shipping_branch', $shippingChildren['sat_shipping']['children']);
        $this->assertArrayHasKey('sat_shipping_door', $shippingChildren['sat_shipping']['children']);
        $this->assertArrayHasKey('sat_shipping_info', $sidebarChildren);
    }

    /**
     * @return array<string, mixed>
     */
    private function createBaseLayout(): array
    {
        return [
            'components' => [
                'checkout' => [
                    'children' => [
                        'steps' => [
                            'children' => [
                                'shipping-step' => [
                                    'children' => [
                                        'shippingAddress' => [
                                            'children' => [],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'sidebar' => [
                            'children' => [
                                'shipping-information' => [
                                    'children' => [],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
