<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Checkout\Validator;

use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Krombox\SatShipping\Model\Checkout\Validator\DoorAddressValidator;
use Magento\Framework\Validation\ValidationResult;
use Magento\Framework\Validation\ValidationResultFactory;
use PHPUnit\Framework\TestCase;

class DoorAddressValidatorTest extends TestCase
{
    private DoorAddressValidator $validator;

    protected function setUp(): void
    {
        $validationResultFactory = $this->createMock(ValidationResultFactory::class);
        $validationResultFactory->method('create')
            ->willReturnCallback(static fn (array $data): ValidationResult => new ValidationResult($data['errors']));

        $this->validator = new DoorAddressValidator($validationResultFactory);
    }

    public function testEmptyAddressFails(): void
    {
        $result = $this->validator->validate(new ShippingInformationData(SatShipping::METHOD_DOORS, 'city-1', '', ''));

        $this->assertFalse($result->isValid());
        $this->assertSame(
            'Please enter a SAT Shipping address for the chosen shipping method.',
            (string)$result->getErrors()[0]
        );
    }

    public function testAddressAtMaxUtf8LengthPasses(): void
    {
        $address = str_repeat('ї', DoorAddressValidator::MAX_LENGTH);
        $result = $this->validator->validate(
            new ShippingInformationData(SatShipping::METHOD_DOORS, 'city-1', '', $address)
        );

        $this->assertTrue($result->isValid());
    }

    public function testAddressExceedingMaxUtf8LengthFails(): void
    {
        $address = str_repeat('ї', DoorAddressValidator::MAX_LENGTH + 1);
        $result = $this->validator->validate(
            new ShippingInformationData(SatShipping::METHOD_DOORS, 'city-1', '', $address)
        );

        $this->assertFalse($result->isValid());
        $this->assertSame('SAT Shipping address must not exceed 255 characters.', (string)$result->getErrors()[0]);
    }
}
