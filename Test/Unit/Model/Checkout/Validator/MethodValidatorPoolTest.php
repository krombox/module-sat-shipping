<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Checkout\Validator;

use Krombox\SatShipping\Model\Checkout\Validator\MethodValidatorPool;
use Krombox\SatShipping\Model\Checkout\Validator\ShippingInformationValidatorInterface;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

class MethodValidatorPoolTest extends TestCase
{
    public function testHasAndGetReturnConfiguredValidator(): void
    {
        $validator = $this->createMock(ShippingInformationValidatorInterface::class);
        $pool = new MethodValidatorPool(['branch' => $validator]);

        $this->assertTrue($pool->has('branch'));
        $this->assertFalse($pool->has('doors'));
        $this->assertSame($validator, $pool->get('branch'));
    }

    public function testGetThrowsForUnsupportedMethod(): void
    {
        $pool = new MethodValidatorPool();

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Unsupported SAT Shipping method "unknown".');

        $pool->get('unknown');
    }

    public function testConstructorRejectsInvalidValidator(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MethodValidatorPool(['branch' => new \stdClass()]);
    }
}
