<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Checkout\Validator;

use Krombox\SatShipping\Api\BranchRepositoryInterface;
use Krombox\SatShipping\Api\Data\BranchInterface;
use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Krombox\SatShipping\Model\Checkout\Validator\BranchValidator;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Validation\ValidationResult;
use Magento\Framework\Validation\ValidationResultFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class BranchValidatorTest extends TestCase
{
    private BranchRepositoryInterface&MockObject $branchRepository;
    private BranchValidator $validator;

    protected function setUp(): void
    {
        $this->branchRepository = $this->createMock(BranchRepositoryInterface::class);
        $validationResultFactory = $this->createMock(ValidationResultFactory::class);
        $validationResultFactory->method('create')
            ->willReturnCallback(static fn (array $data): ValidationResult => new ValidationResult($data['errors']));

        $this->validator = new BranchValidator($this->branchRepository, $validationResultFactory);
    }

    public function testEmptyBranchRefFails(): void
    {
        $result = $this->validator->validate(new ShippingInformationData(SatShipping::METHOD_BRANCH, 'city-1', '', ''));

        $this->assertFalse($result->isValid());
        $this->assertSame(
            'Please select a SAT Shipping branch for the chosen shipping method.',
            (string)$result->getErrors()[0]
        );
    }

    public function testMissingBranchFails(): void
    {
        $this->branchRepository->method('getByRef')->with('missing')->willThrowException(new NoSuchEntityException());

        $result = $this->validator->validate(
            new ShippingInformationData(SatShipping::METHOD_BRANCH, 'city-1', 'missing', '')
        );

        $this->assertFalse($result->isValid());
        $this->assertSame('The selected SAT Shipping branch is not valid.', (string)$result->getErrors()[0]);
    }

    public function testInactiveBranchFails(): void
    {
        $this->branchRepository->method('getByRef')->with('branch-1')->willReturn($this->createBranch(false, 'city-1'));

        $result = $this->validator->validate(
            new ShippingInformationData(SatShipping::METHOD_BRANCH, 'city-1', 'branch-1', '')
        );

        $this->assertFalse($result->isValid());
        $this->assertSame(
            'The selected SAT Shipping branch is not available for the chosen city.',
            (string)$result->getErrors()[0]
        );
    }

    public function testMismatchedCityFails(): void
    {
        $this->branchRepository->method('getByRef')->with('branch-1')->willReturn($this->createBranch(true, 'city-2'));

        $result = $this->validator->validate(
            new ShippingInformationData(SatShipping::METHOD_BRANCH, 'city-1', 'branch-1', '')
        );

        $this->assertFalse($result->isValid());
        $this->assertSame(
            'The selected SAT Shipping branch is not available for the chosen city.',
            (string)$result->getErrors()[0]
        );
    }

    public function testValidBranchPasses(): void
    {
        $this->branchRepository->method('getByRef')->with('branch-1')->willReturn($this->createBranch(true, 'city-1'));

        $result = $this->validator->validate(
            new ShippingInformationData(SatShipping::METHOD_BRANCH, 'city-1', 'branch-1', '')
        );

        $this->assertTrue($result->isValid());
    }

    private function createBranch(bool $isActive, string $cityRef): BranchInterface
    {
        $branch = $this->createMock(BranchInterface::class);
        $branch->method('getIsActive')->willReturn($isActive);
        $branch->method('getCityRef')->willReturn($cityRef);

        return $branch;
    }
}
