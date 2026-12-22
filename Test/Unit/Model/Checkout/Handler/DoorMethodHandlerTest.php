<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Checkout\Handler;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterfaceFactory;
use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Checkout\Handler\DoorMethodHandler;
use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Krombox\SatShipping\Model\Checkout\Validator\ShippingInformationValidatorInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Validation\ValidationResult;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class DoorMethodHandlerTest extends TestCase
{
    private ShippingInformationValidatorInterface&MockObject $validator;
    private ShippingDetailsInterfaceFactory&MockObject $shippingDetailsFactory;
    private DoorMethodHandler $handler;

    protected function setUp(): void
    {
        $this->validator = $this->createMock(ShippingInformationValidatorInterface::class);
        $this->shippingDetailsFactory = $this->createMock(ShippingDetailsInterfaceFactory::class);

        $this->handler = new DoorMethodHandler(
            $this->validator,
            $this->shippingDetailsFactory
        );
    }

    public function testHandleBuildsShippingDetailsForDoorDelivery(): void
    {
        $data = new ShippingInformationData(SatShipping::METHOD_DOORS, 'city-1', '', 'Khreshchatyk 1');
        $this->validator->expects($this->once())
            ->method('validate')
            ->with($data)
            ->willReturn(new ValidationResult([]));

        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->expects($this->once())->method('setCityRef')->with('city-1')->willReturnSelf();
        $details->expects($this->once())->method('setBranchRef')->with(null)->willReturnSelf();
        $details->expects($this->once())->method('setDoorAddress')->with('Khreshchatyk 1')->willReturnSelf();

        $this->shippingDetailsFactory->expects($this->once())->method('create')->willReturn($details);

        $this->assertSame($details, $this->handler->handle($data));
    }

    public function testHandleThrowsLocalizedExceptionWhenValidationFails(): void
    {
        $data = new ShippingInformationData(SatShipping::METHOD_DOORS, '', '', '');
        $this->validator->expects($this->once())
            ->method('validate')
            ->with($data)
            ->willReturn(new ValidationResult([__('Missing city.'), __('Missing address.')]));

        $this->shippingDetailsFactory->expects($this->never())->method('create');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Missing city. Missing address.');

        $this->handler->handle($data);
    }
}
