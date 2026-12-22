<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Rate;

use Krombox\SatShipping\Api\ClientInterface;
use Krombox\SatShipping\Api\Data\Request\CalculateRequestInterfaceFactory;
use Krombox\SatShipping\Api\Data\Request\CargoUnitInterfaceFactory;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodInterface;
use Krombox\SatShipping\Model\Converter\CurrencyConverter;
use Psr\Log\LoggerInterface;

class RateCalculator
{
    /**
     * @param ClientInterface $client
     * @param CalculateRequestInterfaceFactory $calculateRequestFactory
     * @param CargoUnitInterfaceFactory $cargoUnitFactory
     * @param SenderResolver $senderResolver
     * @param CurrencyConverter $currencyConverter
     * @param RateCache $rateCache
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ClientInterface $client,
        private readonly CalculateRequestInterfaceFactory $calculateRequestFactory,
        private readonly CargoUnitInterfaceFactory $cargoUnitFactory,
        private readonly SenderResolver $senderResolver,
        private readonly CurrencyConverter $currencyConverter,
        private readonly RateCache $rateCache,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param DeliveryMethodInterface $method
     * @param RateContext $context
     * @return float|null
     */
    public function calculate(DeliveryMethodInterface $method, RateContext $context): ?float
    {
        try {
            $sender = $this->senderResolver->resolveForRate($context->storeId);
            if ($sender === null || $context->shippingDetails === null) {
                $this->logger->warning(sprintf(
                    'SAT Shipping: cannot resolve sender or recipient for method "%s"',
                    $method->getCode()
                ));

                return null;
            }

            $units = [];
            foreach ($context->cargoUnits as $unit) {
                $units[] = $this->cargoUnitFactory->create([
                    'weight' => $unit->getWeight(),
                    'declaredCost' => $this->currencyConverter->toUah($unit->getDeclaredCost(), $context->storeId),
                    'cargoType' => $unit->getCargoType(),
                    'description' => $unit->getDescription(),
                    'length' => $unit->getLength(),
                    'width' => $unit->getWidth(),
                    'height' => $unit->getHeight(),
                ]);
            }

            $request = $this->calculateRequestFactory->create([
                'sender' => $sender,
                'recipient' => $method->resolveRecipient($context->shippingDetails),
                'units' => $units,
            ]);

            $cost = $this->rateCache->load($request, $context->storeId);
            if ($cost === null) {
                $calculation = $this->client->calculate($request, $context->storeId);
                $cost = $calculation->getCost();
                if ($cost === null) {
                    $this->logger->warning(sprintf(
                        'SAT Shipping: calculation result for method "%s" has no cost',
                        $method->getCode()
                    ));

                    return null;
                }

                $this->rateCache->save($request, $cost, $context->storeId);
            }

            return $this->currencyConverter->fromUah($cost, $context->storeId);
        } catch (\Throwable $e) {
            $this->logger->error(
                sprintf('SAT Shipping "%s" rate calculation failed: %s', $method->getCode(), $e->getMessage())
            );

            return null;
        }
    }
}
