<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Quote\ValidationRule;

use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Krombox\SatShipping\Model\Checkout\ShippingInformationDataFactory;
use Krombox\SatShipping\Model\Checkout\Validator\MethodValidatorPool;
use Krombox\SatShipping\Model\Checkout\Validator\ShippingInformationValidatorInterface;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Krombox\SatShipping\Model\Quote\ValidationRule\SatShippingValidationRule;
use Magento\Framework\Validation\ValidationResult;
use Magento\Framework\Validation\ValidationResultFactory;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Rate;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SatShippingValidationRuleTest extends TestCase
{
    private ShippingInformationDataFactory&MockObject $dataFactory;
    private ValidationResultFactory&MockObject $validationResultFactory;
    private ShippingInformationValidatorInterface&MockObject $branchValidator;
    private SatShippingValidationRule $rule;

    protected function setUp(): void
    {
        $this->dataFactory = $this->createMock(ShippingInformationDataFactory::class);
        $this->validationResultFactory = $this->createMock(ValidationResultFactory::class);
        $this->validationResultFactory->method('create')
            ->willReturnCallback(static fn (array $data): ValidationResult => new ValidationResult($data['errors']));
        $this->branchValidator = $this->createMock(ShippingInformationValidatorInterface::class);

        $this->rule = new SatShippingValidationRule(
            new MethodValidatorPool(['branch' => $this->branchValidator]),
            $this->dataFactory,
            $this->validationResultFactory
        );
    }

    public function testVirtualQuoteSkipsValidation(): void
    {
        $quote = $this->createMock(Quote::class);
        $quote->method('isVirtual')->willReturn(true);

        $this->branchValidator->expects($this->never())->method('validate');

        $results = $this->rule->validate($quote);
        $this->assertCount(1, $results);
        $this->assertTrue($results[0]->isValid());
    }

    public function testMissingShippingMethodSkipsValidation(): void
    {
        $address = $this->createMock(Address::class);
        $address->method('getShippingMethod')->willReturn('');
        $address->expects($this->never())->method('getShippingRateByCode');

        $results = $this->rule->validate($this->createQuote($address));
        $this->assertCount(1, $results);
        $this->assertTrue($results[0]->isValid());
    }

    public function testMissingRateSkipsValidation(): void
    {
        $address = $this->createMock(Address::class);
        $address->method('getShippingMethod')->willReturn('satshipping_branch');
        $address->method('getShippingRateByCode')->with('satshipping_branch')->willReturn(false);

        $this->branchValidator->expects($this->never())->method('validate');

        $results = $this->rule->validate($this->createQuote($address));
        $this->assertCount(1, $results);
        $this->assertTrue($results[0]->isValid());
    }

    public function testNonSatCarrierSkipsValidation(): void
    {
        $rate = $this->createRate('flatrate', 'flatrate');
        $address = $this->createAddress('flatrate_flatrate', $rate, null, null, null);

        $this->branchValidator->expects($this->never())->method('validate');

        $results = $this->rule->validate($this->createQuote($address));
        $this->assertCount(1, $results);
        $this->assertTrue($results[0]->isValid());
    }

    public function testDelegatesToMethodValidatorDirectly(): void
    {
        $rate = $this->createRate('satshipping', 'branch');
        $address = $this->createAddress('satshipping_branch', $rate, ' city-1 ', ' branch-1 ', '');
        $data = new ShippingInformationData('branch', 'city-1', 'branch-1', '');
        $expectedResult = new ValidationResult([]);

        $this->dataFactory->expects($this->once())
            ->method('create')
            ->with([
                'methodCode' => 'branch',
                'cityRef' => 'city-1',
                'branchRef' => 'branch-1',
                'doorAddress' => '',
            ])
            ->willReturn($data);

        $this->branchValidator->expects($this->once())
            ->method('validate')
            ->with($data)
            ->willReturn($expectedResult);

        $results = $this->rule->validate($this->createQuote($address));
        $this->assertSame([$expectedResult], $results);
    }

    public function testReturnsValidatorErrorsDirectly(): void
    {
        $rate = $this->createRate('satshipping', 'branch');
        $address = $this->createAddress('satshipping_branch', $rate, '', '', '');
        $data = new ShippingInformationData('branch', '', '', '');
        $expectedResult = new ValidationResult([__('Please select a SAT Shipping city.')]);

        $this->dataFactory->method('create')->willReturn($data);
        $this->branchValidator->method('validate')->with($data)->willReturn($expectedResult);

        $results = $this->rule->validate($this->createQuote($address));
        $this->assertSame([$expectedResult], $results);
    }

    public function testUnsupportedSatMethodReturnsInvalidResult(): void
    {
        $rate = $this->createRate('satshipping', 'unknown');
        $address = $this->createAddress('satshipping_unknown', $rate, 'city-1', '', '');

        $this->branchValidator->expects($this->never())->method('validate');

        $results = $this->rule->validate($this->createQuote($address));
        $this->assertCount(1, $results);
        $this->assertFalse($results[0]->isValid());
        $this->assertSame('Unsupported SAT Shipping method "unknown".', (string)$results[0]->getErrors()[0]);
    }

    private function createRate(string $carrier, string $method): Rate
    {
        $rate = $this->getMockBuilder(Rate::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getData'])
            ->getMock();
        $rate->method('getData')->willReturnMap([
            ['carrier', null, $carrier],
            ['method', null, $method],
        ]);

        return $rate;
    }

    private function createAddress(
        string $shippingMethod,
        Rate $rate,
        ?string $cityRef,
        ?string $branchRef,
        ?string $doorAddress
    ): Address&MockObject {
        $address = $this->createMock(Address::class);
        $address->method('getShippingMethod')->willReturn($shippingMethod);
        $address->method('getShippingRateByCode')->with($shippingMethod)->willReturn($rate);
        $address->method('getData')->willReturnMap([
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF, null, $cityRef],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF, null, $branchRef],
            [CustomAttributeList::ATTRIBUTE_SATSHIPPING_DOOR_ADDRESS, null, $doorAddress],
        ]);

        return $address;
    }

    private function createQuote(Address&MockObject $address): Quote&MockObject
    {
        $quote = $this->createMock(Quote::class);
        $quote->method('isVirtual')->willReturn(false);
        $quote->method('getShippingAddress')->willReturn($address);

        return $quote;
    }
}
