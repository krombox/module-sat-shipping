<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Rate;

use Krombox\SatShipping\Api\ClientInterface;
use Krombox\SatShipping\Api\Data\Request\CalculateRequestInterface;
use Krombox\SatShipping\Api\Data\Request\CalculateRequestInterfaceFactory;
use Krombox\SatShipping\Api\Data\Request\CargoUnitInterface;
use Krombox\SatShipping\Api\Data\Request\CargoUnitInterfaceFactory;
use Krombox\SatShipping\Api\Data\Request\RecipientInterface;
use Krombox\SatShipping\Api\Data\Request\SenderInterface;
use Krombox\SatShipping\Api\Data\Response\CalculationResponseInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodInterface;
use Krombox\SatShipping\Model\Converter\CurrencyConverter;
use Krombox\SatShipping\Model\Rate\RateCache;
use Krombox\SatShipping\Model\Rate\RateCalculator;
use Krombox\SatShipping\Model\Rate\RateContext;
use Krombox\SatShipping\Model\Rate\SenderResolver;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class RateCalculatorTest extends TestCase
{
    private ClientInterface&MockObject $client;
    private CalculateRequestInterfaceFactory&MockObject $calculateRequestFactory;
    private CargoUnitInterfaceFactory&MockObject $cargoUnitFactory;
    private SenderResolver&MockObject $senderResolver;
    private CurrencyConverter&MockObject $currencyConverter;
    private RateCache&MockObject $rateCache;
    private LoggerInterface&MockObject $logger;
    private RateCalculator $calculator;

    protected function setUp(): void
    {
        $this->client = $this->createMock(ClientInterface::class);
        $this->calculateRequestFactory = $this->createMock(CalculateRequestInterfaceFactory::class);
        $this->cargoUnitFactory = $this->createMock(CargoUnitInterfaceFactory::class);
        $this->senderResolver = $this->createMock(SenderResolver::class);
        $this->currencyConverter = $this->createMock(CurrencyConverter::class);
        $this->rateCache = $this->createMock(RateCache::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->calculator = new RateCalculator(
            $this->client,
            $this->calculateRequestFactory,
            $this->cargoUnitFactory,
            $this->senderResolver,
            $this->currencyConverter,
            $this->rateCache,
            $this->logger
        );
    }

    public function testCalculateReturnsConvertedCost(): void
    {
        $sender = $this->createMock(SenderInterface::class);
        $recipient = $this->createMock(RecipientInterface::class);
        $details = $this->createMock(ShippingDetailsInterface::class);
        $inputUnit = $this->createMock(CargoUnitInterface::class);
        $convertedUnit = $this->createMock(CargoUnitInterface::class);
        $request = $this->createMock(CalculateRequestInterface::class);
        $response = $this->createMock(CalculationResponseInterface::class);
        $method = $this->createMock(DeliveryMethodInterface::class);

        $inputUnit->method('getWeight')->willReturn(3.5);
        $inputUnit->method('getDeclaredCost')->willReturn(100.0);
        $inputUnit->method('getCargoType')->willReturn('Базовый');
        $inputUnit->method('getDescription')->willReturn('Box');
        $inputUnit->method('getLength')->willReturn(30.0);
        $inputUnit->method('getWidth')->willReturn(20.0);
        $inputUnit->method('getHeight')->willReturn(10.0);

        $this->senderResolver->expects($this->once())
            ->method('resolveForRate')
            ->with(2)
            ->willReturn($sender);

        $this->currencyConverter->expects($this->once())
            ->method('toUah')
            ->with(100.0, 2)
            ->willReturn(4000.0);

        $this->cargoUnitFactory->expects($this->once())
            ->method('create')
            ->with([
                'weight' => 3.5,
                'declaredCost' => 4000.0,
                'cargoType' => 'Базовый',
                'description' => 'Box',
                'length' => 30.0,
                'width' => 20.0,
                'height' => 10.0,
            ])
            ->willReturn($convertedUnit);

        $method->expects($this->once())
            ->method('resolveRecipient')
            ->with($details)
            ->willReturn($recipient);

        $this->calculateRequestFactory->expects($this->once())
            ->method('create')
            ->with([
                'sender' => $sender,
                'recipient' => $recipient,
                'units' => [$convertedUnit],
            ])
            ->willReturn($request);

        $response->method('getCost')->willReturn(200.0);
        $this->client->expects($this->once())
            ->method('calculate')
            ->with($request, 2)
            ->willReturn($response);

        $this->currencyConverter->expects($this->once())
            ->method('fromUah')
            ->with(200.0, 2)
            ->willReturn(5.0);

        $context = new RateContext(2, 'UA', 3.5, 100.0, 100.0, $details, [$inputUnit]);

        $this->assertSame(5.0, $this->calculator->calculate($method, $context));
    }

    public function testCalculateReturnsNullAndLogsWarningWhenSenderIsMissing(): void
    {
        $method = $this->createMock(DeliveryMethodInterface::class);
        $method->method('getCode')->willReturn('branch');
        $details = $this->createMock(ShippingDetailsInterface::class);

        $this->senderResolver->method('resolveForRate')->with(1)->willReturn(null);
        $this->logger->expects($this->once())->method('warning');
        $this->client->expects($this->never())->method('calculate');

        $context = new RateContext(1, 'UA', 1.0, 50.0, 50.0, $details);

        $this->assertNull($this->calculator->calculate($method, $context));
    }

    public function testCalculateReturnsNullAndLogsWarningWhenShippingDetailsAreMissing(): void
    {
        $method = $this->createMock(DeliveryMethodInterface::class);
        $method->method('getCode')->willReturn('doors');
        $sender = $this->createMock(SenderInterface::class);

        $this->senderResolver->method('resolveForRate')->with(1)->willReturn($sender);
        $this->logger->expects($this->once())->method('warning');
        $this->client->expects($this->never())->method('calculate');

        $context = new RateContext(1, 'UA', 1.0, 50.0, 50.0, null);

        $this->assertNull($this->calculator->calculate($method, $context));
    }

    public function testCalculateReturnsNullAndLogsWarningWhenCostIsNull(): void
    {
        $method = $this->createMock(DeliveryMethodInterface::class);
        $method->method('getCode')->willReturn('branch');
        $method->method('resolveRecipient')->willReturn($this->createMock(RecipientInterface::class));

        $this->senderResolver->method('resolveForRate')->willReturn($this->createMock(SenderInterface::class));
        $this->calculateRequestFactory->method('create')
            ->willReturn($this->createMock(CalculateRequestInterface::class));

        $response = $this->createMock(CalculationResponseInterface::class);
        $response->method('getCost')->willReturn(null);
        $this->client->method('calculate')->willReturn($response);

        $this->logger->expects($this->once())->method('warning');
        $this->currencyConverter->expects($this->never())->method('fromUah');

        $context = new RateContext(1, 'UA', 1.0, 50.0, 50.0, $this->createMock(ShippingDetailsInterface::class));

        $this->assertNull($this->calculator->calculate($method, $context));
    }

    public function testCalculateReturnsNullAndLogsErrorOnException(): void
    {
        $method = $this->createMock(DeliveryMethodInterface::class);
        $method->method('getCode')->willReturn('branch');

        $this->senderResolver->method('resolveForRate')
            ->willThrowException(new \RuntimeException('API unavailable'));
        $this->logger->expects($this->once())
            ->method('error')
            ->with('SAT Shipping "branch" rate calculation failed: API unavailable');

        $context = new RateContext(1, 'UA', 1.0, 50.0, 50.0, $this->createMock(ShippingDetailsInterface::class));

        $this->assertNull($this->calculator->calculate($method, $context));
    }

    public function testCalculateUsesCachedCostWithoutCallingClient(): void
    {
        $method = $this->createMock(DeliveryMethodInterface::class);
        $method->method('resolveRecipient')->willReturn($this->createMock(RecipientInterface::class));
        $request = $this->createMock(CalculateRequestInterface::class);

        $this->senderResolver->method('resolveForRate')->willReturn($this->createMock(SenderInterface::class));
        $this->calculateRequestFactory->method('create')->willReturn($request);
        $this->rateCache->expects($this->once())->method('load')->with($request, 1)->willReturn(200.0);
        $this->rateCache->expects($this->never())->method('save');
        $this->client->expects($this->never())->method('calculate');
        $this->currencyConverter->expects($this->once())
            ->method('fromUah')
            ->with(200.0, 1)
            ->willReturn(5.0);

        $context = new RateContext(1, 'UA', 1.0, 50.0, 50.0, $this->createMock(ShippingDetailsInterface::class));

        $this->assertSame(5.0, $this->calculator->calculate($method, $context));
    }
}
