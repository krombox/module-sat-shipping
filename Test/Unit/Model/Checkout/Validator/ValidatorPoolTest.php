<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Checkout\Validator;

use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Krombox\SatShipping\Model\Checkout\Validator\ShippingInformationValidatorInterface;
use Krombox\SatShipping\Model\Checkout\Validator\ValidatorPool;
use Magento\Framework\Validation\ValidationResult;
use Magento\Framework\Validation\ValidationResultFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ValidatorPoolTest extends TestCase
{
    private ValidationResultFactory&MockObject $validationResultFactory;

    protected function setUp(): void
    {
        $this->validationResultFactory = $this->createMock(ValidationResultFactory::class);
        $this->validationResultFactory->method('create')
            ->willReturnCallback(static fn (array $data): ValidationResult => new ValidationResult($data['errors']));
    }

    public function testValidateReturnsValidResultWhenPoolIsEmpty(): void
    {
        $pool = new ValidatorPool($this->validationResultFactory);
        $result = $pool->validate(new ShippingInformationData(SatShipping::METHOD_BRANCH, 'city-1', 'branch-1', ''));

        $this->assertTrue($result->isValid());
        $this->assertSame([], $result->getErrors());
    }

    public function testValidateReturnsValidResultWhenAllValidatorsPass(): void
    {
        $data = new ShippingInformationData(SatShipping::METHOD_BRANCH, 'city-1', 'branch-1', '');
        $first = $this->createMock(ShippingInformationValidatorInterface::class);
        $first->expects($this->once())->method('validate')->with($data)->willReturn(new ValidationResult([]));

        $second = $this->createMock(ShippingInformationValidatorInterface::class);
        $second->expects($this->once())->method('validate')->with($data)->willReturn(new ValidationResult([]));

        $pool = new ValidatorPool($this->validationResultFactory, [$first, $second]);
        $result = $pool->validate($data);

        $this->assertTrue($result->isValid());
    }

    public function testValidateAggregatesErrorsFromAllFailingValidators(): void
    {
        $data = new ShippingInformationData(SatShipping::METHOD_BRANCH, '', '', '');
        $errorOne = __('Error one.');
        $errorTwo = __('Error two.');
        $errorThree = __('Error three.');

        $passing = $this->createMock(ShippingInformationValidatorInterface::class);
        $passing->method('validate')->willReturn(new ValidationResult([]));

        $failingOne = $this->createMock(ShippingInformationValidatorInterface::class);
        $failingOne->method('validate')->willReturn(new ValidationResult([$errorOne]));

        $failingTwo = $this->createMock(ShippingInformationValidatorInterface::class);
        $failingTwo->method('validate')->willReturn(new ValidationResult([$errorTwo, $errorThree]));

        $pool = new ValidatorPool($this->validationResultFactory, [$failingOne, $passing, $failingTwo]);
        $result = $pool->validate($data);

        $this->assertFalse($result->isValid());
        $this->assertSame([$errorOne, $errorTwo, $errorThree], $result->getErrors());
    }

    public function testConstructorRejectsInvalidValidator(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ValidatorPool($this->validationResultFactory, [new \stdClass()]);
    }
}
