<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Checkout\Handler;

use Krombox\SatShipping\Model\Checkout\Handler\MethodHandlerInterface;
use Krombox\SatShipping\Model\Checkout\Handler\MethodHandlerPool;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

class MethodHandlerPoolTest extends TestCase
{
    public function testGetReturnsConfiguredHandler(): void
    {
        $handler = $this->createMock(MethodHandlerInterface::class);
        $pool = new MethodHandlerPool(['branch' => $handler]);

        $this->assertSame($handler, $pool->get('branch'));
    }

    public function testGetThrowsForUnsupportedMethod(): void
    {
        $pool = new MethodHandlerPool();

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Unsupported SAT Shipping method "unknown".');

        $pool->get('unknown');
    }

    public function testConstructorRejectsInvalidHandler(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MethodHandlerPool(['branch' => new \stdClass()]);
    }
}
