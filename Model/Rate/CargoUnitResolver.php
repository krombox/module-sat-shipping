<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Rate;

use Krombox\SatShipping\Api\CargoUnitResolverInterface;
use Krombox\SatShipping\Api\Data\Request\CargoUnitInterface;
use Krombox\SatShipping\Api\Data\Request\CargoUnitInterfaceFactory;
use Krombox\SatShipping\Model\CargoType;
use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\Converter\WeightConverter;
use Krombox\SatShipping\Model\Resolver\DimensionResolver;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Psr\Log\LoggerInterface;

class CargoUnitResolver implements CargoUnitResolverInterface
{
    public const MAX_DETAILED_UNITS = 50;
    private const CONFIGURABLE_TYPE = 'configurable';

    /**
     * @param Config $config
     * @param WeightConverter $weightConverter
     * @param CargoUnitInterfaceFactory $cargoUnitFactory
     * @param LoggerInterface $logger
     * @param DimensionResolver $dimensionResolver
     */
    public function __construct(
        private readonly Config $config,
        private readonly WeightConverter $weightConverter,
        private readonly CargoUnitInterfaceFactory $cargoUnitFactory,
        private readonly LoggerInterface $logger,
        private readonly DimensionResolver $dimensionResolver
    ) {
    }

    /**
     * @inheritdoc
     */
    public function resolve(RateRequest $request, ?int $storeId = null): array
    {
        $cargoType = $this->config->getCargoType($storeId);

        return $this->buildDetailedUnits($request, $cargoType, $storeId)
            ?: [$this->createFallbackUnit($request, $cargoType, $storeId)];
    }

    /**
     * @param RateRequest $request
     * @param string $cargoType
     * @param int|null $storeId
     * @return CargoUnitInterface[]
     */
    private function buildDetailedUnits(RateRequest $request, string $cargoType, ?int $storeId): array
    {
        $attributes = $this->config->getDimensionAttributes();
        if (
            $attributes === null
            || CargoType::tryFrom($cargoType)?->isCustomizable() !== true
        ) {
            return [];
        }

        $allItems = $request->getAllItems();
        if (!is_array($allItems) || $allItems === []) {
            return [];
        }

        $units = [];
        $weightOnlyWeight = 0.0;
        $weightOnlyDeclaredCost = 0.0;
        $hasWeightOnly = false;

        foreach ($allItems as $item) {
            if (!$this->isShippable($item)) {
                continue;
            }

            $qty = (int)ceil((float)$item->getTotalQty());
            if ($qty <= 0) {
                continue;
            }

            $weight = $this->weightConverter->toKg((float)$item->getWeight(), $storeId);
            $declaredCost = $this->resolveDeclaredCost($item);
            $dimensions = $this->dimensionResolver->resolve($item->getProduct(), $attributes);

            if ($dimensions === null) {
                $weightOnlyWeight += $weight * $qty;
                $weightOnlyDeclaredCost += $declaredCost * $qty;
                $hasWeightOnly = true;
                continue;
            }

            $projectedCount = count($units) + $qty + ($hasWeightOnly ? 1 : 0);
            if ($projectedCount > self::MAX_DETAILED_UNITS) {
                $this->logger->warning(sprintf(
                    'SAT Shipping: cart exceeds %d detailed cargo units; falling back to single weight-only unit.',
                    self::MAX_DETAILED_UNITS
                ));

                return [];
            }

            $data = [
                'weight' => $weight,
                'declaredCost' => $declaredCost,
                'cargoType' => $cargoType,
                'length' => $dimensions->length,
                'width' => $dimensions->width,
                'height' => $dimensions->height,
            ];

            for ($i = 0; $i < $qty; $i++) {
                $units[] = $this->cargoUnitFactory->create($data);
            }
        }

        if ($hasWeightOnly) {
            if (count($units) + 1 > self::MAX_DETAILED_UNITS) {
                $this->logger->warning(sprintf(
                    'SAT Shipping: cart exceeds %d detailed cargo units; falling back to single weight-only unit.',
                    self::MAX_DETAILED_UNITS
                ));

                return [];
            }

            $units[] = $this->cargoUnitFactory->create([
                'weight' => $weightOnlyWeight,
                'declaredCost' => $weightOnlyDeclaredCost,
                'cargoType' => $cargoType,
            ]);
        }

        return $units;
    }

    /**
     * @param mixed $item
     * @return bool
     * @phpstan-assert-if-true AbstractItem $item
     */
    private function isShippable(mixed $item): bool
    {
        if (!$item instanceof AbstractItem || $item->getHasChildren()) {
            return false;
        }

        $product = $item->getProduct();

        return $product !== null && !$product->isVirtual();
    }

    /**
     * @param AbstractItem $item
     * @return float
     */
    private function resolveDeclaredCost(AbstractItem $item): float
    {
        $parent = $item->getParentItem();
        if ($parent instanceof AbstractItem && $parent->getProductType() === self::CONFIGURABLE_TYPE) {
            return max(0.0, (float)$parent->getBasePrice());
        }

        return max(0.0, (float)$item->getBasePrice());
    }

    /**
     * @param RateRequest $request
     * @param string $cargoType
     * @param int|null $storeId
     * @return CargoUnitInterface
     */
    private function createFallbackUnit(RateRequest $request, string $cargoType, ?int $storeId): CargoUnitInterface
    {
        return $this->cargoUnitFactory->create([
            'weight' => $this->weightConverter->toKg((float)$request->getPackageWeight(), $storeId),
            'declaredCost' => max(0.0, (float)$request->getPackageValue()),
            'cargoType' => $cargoType,
        ]);
    }
}
