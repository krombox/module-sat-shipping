<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Plugin\Quote;

use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\Data\DimensionAttributes;
use Krombox\SatShipping\Plugin\Quote\AddDimensionAttributes;
use Magento\Quote\Model\Quote\Config as QuoteConfig;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AddDimensionAttributesTest extends TestCase
{
    private Config&MockObject $config;
    private AddDimensionAttributes $plugin;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->plugin = new AddDimensionAttributes($this->config);
    }

    public function testMergesConfiguredAttributesWithoutDuplicates(): void
    {
        $this->config->method('getDimensionAttributes')->willReturn(
            new DimensionAttributes('ts_length', 'width', 'ts_height')
        );

        $subject = $this->createMock(QuoteConfig::class);
        $result = $this->plugin->afterGetProductAttributes($subject, ['sku', 'width']);

        $this->assertSame(['sku', 'width', 'ts_length', 'ts_height'], $result);
    }

    public function testReturnsUnchangedWhenNoneConfigured(): void
    {
        $this->config->method('getDimensionAttributes')->willReturn(null);

        $subject = $this->createMock(QuoteConfig::class);
        $result = $this->plugin->afterGetProductAttributes($subject, ['sku', 'weight']);

        $this->assertSame(['sku', 'weight'], $result);
    }
}
