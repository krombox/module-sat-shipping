<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Carrier\Method;

use Krombox\SatShipping\Api\Data\Request\RecipientInterface;
use Krombox\SatShipping\Api\Data\Request\RecipientInterfaceFactory;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Model\Carrier\Method\DoorsDeliveryMethod;
use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Config\MethodConfig;
use Krombox\SatShipping\Service\CityResolver;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class DoorsDeliveryMethodTest extends TestCase
{
    private MethodConfig&MockObject $config;
    private RecipientInterfaceFactory&MockObject $recipientFactory;
    private CityResolver&MockObject $cityResolver;
    private DoorsDeliveryMethod $method;

    protected function setUp(): void
    {
        $this->config = $this->createMock(MethodConfig::class);
        $this->recipientFactory = $this->createMock(RecipientInterfaceFactory::class);
        $this->cityResolver = $this->createMock(CityResolver::class);
        $this->method = new DoorsDeliveryMethod($this->config, $this->recipientFactory, $this->cityResolver);
    }

    public function testGetCodeAndConfig(): void
    {
        $this->assertSame(SatShipping::METHOD_DOORS, $this->method->getCode());
        $this->assertSame($this->config, $this->method->getConfig());
    }

    public function testHasRecipientChecksCityRefAndDoorDeliveryAvailability(): void
    {
        $this->cityResolver->method('hasDoorDelivery')
            ->willReturnMap([
                ['city-with-doors', true],
                ['city-without-doors', false],
            ]);

        $withDoors = $this->createMock(ShippingDetailsInterface::class);
        $withDoors->method('getCityRef')->willReturn('city-with-doors');

        $withoutDoors = $this->createMock(ShippingDetailsInterface::class);
        $withoutDoors->method('getCityRef')->willReturn('city-without-doors');

        $emptyCity = $this->createMock(ShippingDetailsInterface::class);
        $emptyCity->method('getCityRef')->willReturn('');

        $nullCity = $this->createMock(ShippingDetailsInterface::class);
        $nullCity->method('getCityRef')->willReturn(null);

        $this->assertTrue($this->method->hasRecipient($withDoors));
        $this->assertFalse($this->method->hasRecipient($withoutDoors));
        $this->assertFalse($this->method->hasRecipient($emptyCity));
        $this->assertFalse($this->method->hasRecipient($nullCity));
    }

    public function testResolveRecipientCreatesDoorsRecipientWithAddress(): void
    {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->method('getCityRef')->willReturn('city-ref-1');
        $details->method('getDoorAddress')->willReturn('Main St 10');

        $recipient = $this->createMock(RecipientInterface::class);
        $this->recipientFactory->expects($this->once())
            ->method('create')
            ->with([
                'deliveryToDoors' => true,
                'cityRef' => 'city-ref-1',
                'address' => 'Main St 10',
            ])
            ->willReturn($recipient);

        $this->assertSame($recipient, $this->method->resolveRecipient($details));
    }

    public function testResolveRecipientNormalizesEmptyDoorAddressToNull(): void
    {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->method('getCityRef')->willReturn('city-ref-1');
        $details->method('getDoorAddress')->willReturn('');

        $recipient = $this->createMock(RecipientInterface::class);
        $this->recipientFactory->expects($this->once())
            ->method('create')
            ->with([
                'deliveryToDoors' => true,
                'cityRef' => 'city-ref-1',
                'address' => null,
            ])
            ->willReturn($recipient);

        $this->assertSame($recipient, $this->method->resolveRecipient($details));
    }

    public function testResolveWaybillRecipientCreatesRecipient(): void
    {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->method('getCityRef')->willReturn('city-ref-1');
        $details->method('getDoorAddress')->willReturn('Main St 10');

        $recipient = $this->createMock(RecipientInterface::class);
        $this->recipientFactory->expects($this->once())
            ->method('create')
            ->with([
                'deliveryToDoors' => true,
                'cityRef' => 'city-ref-1',
                'address' => 'Main St 10',
                'ref' => 'cp-ref',
                'phone' => '+380501234567',
                'contactName' => 'John Doe',
            ])
            ->willReturn($recipient);

        $this->assertSame(
            $recipient,
            $this->method->resolveWaybillRecipient($details, 'cp-ref', '+380501234567', 'John Doe')
        );
    }

    public function testResolveWaybillRecipientThrowsWhenCityRefMissing(): void
    {
        $this->expectException(LocalizedException::class);
        $this->method->resolveWaybillRecipient(null);
    }

    public function testResolveWaybillRecipientThrowsWhenDoorAddressMissing(): void
    {
        $details = $this->createMock(ShippingDetailsInterface::class);
        $details->method('getCityRef')->willReturn('city-ref-1');
        $details->method('getDoorAddress')->willReturn('');

        $this->expectException(LocalizedException::class);
        $this->method->resolveWaybillRecipient($details);
    }
}
