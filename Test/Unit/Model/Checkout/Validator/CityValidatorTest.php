<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Checkout\Validator;

use Krombox\SatShipping\Api\CityRepositoryInterface;
use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Krombox\SatShipping\Model\Checkout\Validator\CityValidator;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Validation\ValidationResult;
use Magento\Framework\Validation\ValidationResultFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CityValidatorTest extends TestCase
{
    private CityRepositoryInterface&MockObject $cityRepository;
    private CityValidator $validator;

    protected function setUp(): void
    {
        $this->cityRepository = $this->createMock(CityRepositoryInterface::class);
        $validationResultFactory = $this->createMock(ValidationResultFactory::class);
        $validationResultFactory->method('create')
            ->willReturnCallback(static fn (array $data): ValidationResult => new ValidationResult($data['errors']));

        $this->validator = new CityValidator($this->cityRepository, $validationResultFactory);
    }

    public function testEmptyCityRefFails(): void
    {
        $result = $this->validator->validate(new ShippingInformationData(SatShipping::METHOD_BRANCH, '', '', ''));

        $this->assertFalse($result->isValid());
        $this->assertSame(
            'Please select a SAT Shipping city for the chosen shipping method.',
            (string)$result->getErrors()[0]
        );
    }

    public function testMissingCityFails(): void
    {
        $this->cityRepository->method('getByRef')->with('missing')->willThrowException(new NoSuchEntityException());

        $result = $this->validator->validate(
            new ShippingInformationData(SatShipping::METHOD_BRANCH, 'missing', '', '')
        );

        $this->assertFalse($result->isValid());
        $this->assertSame('The selected SAT Shipping city is not valid.', (string)$result->getErrors()[0]);
    }

    public function testInactiveCityFails(): void
    {
        $this->cityRepository->method('getByRef')->with('city-1')->willReturn($this->createCity(false, true, true));

        $result = $this->validator->validate(
            new ShippingInformationData(SatShipping::METHOD_BRANCH, 'city-1', '', '')
        );

        $this->assertFalse($result->isValid());
        $this->assertSame('The selected SAT Shipping city is no longer available.', (string)$result->getErrors()[0]);
    }

    public function testBranchMethodRequiresHasBranch(): void
    {
        $this->cityRepository->method('getByRef')->with('city-1')->willReturn($this->createCity(true, false, true));

        $result = $this->validator->validate(
            new ShippingInformationData(SatShipping::METHOD_BRANCH, 'city-1', '', '')
        );

        $this->assertFalse($result->isValid());
        $this->assertSame(
            'SAT Shipping branch pickup is not available for the selected city.',
            (string)$result->getErrors()[0]
        );
    }

    public function testDoorsMethodRequiresHasDoorDelivery(): void
    {
        $this->cityRepository->method('getByRef')->with('city-1')->willReturn($this->createCity(true, true, false));

        $result = $this->validator->validate(new ShippingInformationData(SatShipping::METHOD_DOORS, 'city-1', '', ''));

        $this->assertFalse($result->isValid());
        $this->assertSame(
            'SAT Shipping to door is not available for the selected city.',
            (string)$result->getErrors()[0]
        );
    }

    public function testEmptyMethodCodeSkipsServiceAvailabilityCheck(): void
    {
        $this->cityRepository->method('getByRef')->with('city-1')->willReturn($this->createCity(true, false, false));

        $result = $this->validator->validate(new ShippingInformationData('', 'city-1', '', ''));

        $this->assertTrue($result->isValid());
    }

    public function testValidCityAndServicePasses(): void
    {
        $this->cityRepository->method('getByRef')->with('city-1')->willReturn($this->createCity(true, true, true));

        $this->assertTrue(
            $this->validator->validate(new ShippingInformationData(SatShipping::METHOD_BRANCH, 'city-1', '', ''))
                ->isValid()
        );
        $this->assertTrue(
            $this->validator->validate(new ShippingInformationData(SatShipping::METHOD_DOORS, 'city-1', '', ''))
                ->isValid()
        );
    }

    private function createCity(bool $isActive, bool $hasBranch, bool $hasDoorDelivery): CityInterface
    {
        $city = $this->createMock(CityInterface::class);
        $city->method('getIsActive')->willReturn($isActive);
        $city->method('getHasBranch')->willReturn($hasBranch);
        $city->method('getHasDoorDelivery')->willReturn($hasDoorDelivery);

        return $city;
    }
}
