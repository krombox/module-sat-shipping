<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Checkout\Handler;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterfaceFactory;
use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Checkout\Handler\BranchMethodHandler;
use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Krombox\SatShipping\Model\Checkout\Validator\ShippingInformationValidatorInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Validation\ValidationResult;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class BranchMethodHandlerTest extends TestCase
{
    private ShippingInformationValidatorInterface&MockObject $validator;
    private ShippingDetailsInterfaceFactory&MockObject $shippingDetailsFactory;
    private BranchMethodHandler $handler;

    protected function setUp(): void
    {
        $this->validator = $this->createMock(ShippingInformationValidatorInterface::class);
        $this->shippingDetailsFactory = $this->createMock(ShippingDetailsInterfaceFactory::class);

        $this->handler = new BranchMethodHandler(
            $this->validator,
            $this->shippingDetailsFactory
        );
    }

    public function testHandleBuildsShippingDetailsWithBranchRefs(): void
    {
        $data = new ShippingInformationData(SatShipping::METHOD_BRANCH, 'city-1', 'branch-1', '');
        $this->validator->expects($this->once())
            ->method('validate')
            ->with($data)
            ->willReturn(new ValidationResult([]));

        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->expects($this->once())->method('setCityRef')->with('city-1')->willReturnSelf();
        $details->expects($this->once())->method('setBranchRef')->with('branch-1')->willReturnSelf();
        $details->expects($this->once())->method('setDoorAddress')->with(null)->willReturnSelf();

        $this->shippingDetailsFactory->expects($this->once())->method('create')->willReturn($details);

        $this->assertSame($details, $this->handler->handle($data));
    }

    public function testHandleThrowsLocalizedExceptionWhenValidationFails(): void
    {
        $data = new ShippingInformationData(SatShipping::METHOD_BRANCH, '', '', '');
        $this->validator->expects($this->once())
            ->method('validate')
            ->with($data)
            ->willReturn(new ValidationResult([__('Missing city.'), __('Missing branch.')]));

        $this->shippingDetailsFactory->expects($this->never())->method('create');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Missing city. Missing branch.');

        $this->handler->handle($data);
    }
}
