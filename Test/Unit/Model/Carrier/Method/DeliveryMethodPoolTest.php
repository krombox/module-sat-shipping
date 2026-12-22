<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Carrier\Method;

use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodInterface;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodPool;
use Krombox\SatShipping\Model\Config\MethodConfig;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

class DeliveryMethodPoolTest extends TestCase
{
    public function testConstructorThrowsForInvalidMethod(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Delivery method "invalid" must implement');

        new DeliveryMethodPool(['invalid' => new \stdClass()]);
    }

    public function testGetEnabledReturnsOnlyEnabledMethods(): void
    {
        $enabledConfig = $this->createMock(MethodConfig::class);
        $enabledConfig->method('isEnabled')->with(2)->willReturn(true);

        $disabledConfig = $this->createMock(MethodConfig::class);
        $disabledConfig->method('isEnabled')->with(2)->willReturn(false);

        $enabledMethod = $this->createMock(DeliveryMethodInterface::class);
        $enabledMethod->method('getConfig')->willReturn($enabledConfig);

        $disabledMethod = $this->createMock(DeliveryMethodInterface::class);
        $disabledMethod->method('getConfig')->willReturn($disabledConfig);

        $pool = new DeliveryMethodPool([
            'disabled' => $disabledMethod,
            'enabled' => $enabledMethod,
        ]);

        $this->assertSame([$enabledMethod], $pool->getEnabled(2));
    }

    public function testGetReturnsMethodByCode(): void
    {
        $method = $this->createMock(DeliveryMethodInterface::class);
        $pool = new DeliveryMethodPool(['branch' => $method]);

        $this->assertSame($method, $pool->get('branch'));
    }

    public function testGetThrowsForUnknownCode(): void
    {
        $pool = new DeliveryMethodPool();

        $this->expectException(LocalizedException::class);
        $pool->get('unknown');
    }
}
