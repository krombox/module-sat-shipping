<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Shipment;

use Krombox\SatShipping\Api\Data\Request\CargoUnitInterface;
use Krombox\SatShipping\Api\Data\Request\CargoUnitInterfaceFactory;
use Krombox\SatShipping\Model\CargoType;
use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\Converter\CurrencyConverter;
use Krombox\SatShipping\Model\Converter\LengthConverter;
use Krombox\SatShipping\Model\Converter\WeightConverter;
use Krombox\SatShipping\Model\Data\Dimensions;
use Krombox\SatShipping\Model\Data\DimensionsFactory;
use Krombox\SatShipping\Model\Rate\CargoUnitResolver;
use Krombox\SatShipping\Model\Resolver\DimensionResolver;
use Magento\Framework\DataObject;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item as OrderItem;
use Magento\Shipping\Model\Shipment\Request;
use Psr\Log\LoggerInterface;

class WaybillUnitResolver
{
    private const CONFIGURABLE_TYPE = 'configurable';

    /**
     * @param Config $config
     * @param WeightConverter $weightConverter
     * @param LengthConverter $lengthConverter
     * @param CurrencyConverter $currencyConverter
     * @param CargoUnitInterfaceFactory $cargoUnitFactory
     * @param DimensionResolver $dimensionResolver
     * @param DimensionsFactory $dimensionsFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Config $config,
        private readonly WeightConverter $weightConverter,
        private readonly LengthConverter $lengthConverter,
        private readonly CurrencyConverter $currencyConverter,
        private readonly CargoUnitInterfaceFactory $cargoUnitFactory,
        private readonly DimensionResolver $dimensionResolver,
        private readonly DimensionsFactory $dimensionsFactory,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param Request $request
     * @param Order $order
     * @param string $cargoType
     * @param int|null $storeId
     * @return CargoUnitInterface[]
     */
    public function resolve(
        Request $request,
        Order $order,
        string $cargoType,
        ?int $storeId
    ): array {
        $packageWeight = $this->weightConverter->toKg((float)$request->getPackageWeight(), $storeId);
        $packageDeclaredCost = $this->resolvePackageDeclaredCost($request, $order, $storeId);
        $description = $this->config->getCargoDescription($storeId);

        $popupDimensions = $this->resolvePopupDimensions($request->getPackageParams());
        if ($popupDimensions !== null) {
            return [$this->cargoUnitFactory->create([
                'weight' => $packageWeight,
                'declaredCost' => $packageDeclaredCost,
                'cargoType' => $cargoType,
                'description' => $description,
                'length' => $popupDimensions->length,
                'width' => $popupDimensions->width,
                'height' => $popupDimensions->height,
            ])];
        }

        $units = $this->buildDetailedUnits($request, $order, $cargoType, $description, $storeId);
        if ($units !== []) {
            if (count($units) === 1 && (float)$request->getPackageWeight() > 0) {
                $unit = $units[0];
                $unitData = [
                    'weight' => $packageWeight,
                    'declaredCost' => $unit->getDeclaredCost(),
                    'cargoType' => $unit->getCargoType(),
                    'description' => $unit->getDescription(),
                ];
                if ($unit->getLength() !== null && $unit->getWidth() !== null && $unit->getHeight() !== null) {
                    $unitData['length'] = $unit->getLength();
                    $unitData['width'] = $unit->getWidth();
                    $unitData['height'] = $unit->getHeight();
                }

                return [$this->cargoUnitFactory->create($unitData)];
            }

            return $units;
        }

        return [$this->cargoUnitFactory->create([
            'weight' => $packageWeight,
            'declaredCost' => $packageDeclaredCost,
            'cargoType' => $cargoType,
            'description' => $description,
        ])];
    }

    /**
     * @param Request $request
     * @param Order $order
     * @param string $cargoType
     * @param string $description
     * @param int|null $storeId
     * @return CargoUnitInterface[]
     */
    private function buildDetailedUnits(
        Request $request,
        Order $order,
        string $cargoType,
        string $description,
        ?int $storeId
    ): array {
        $attributes = $this->config->getDimensionAttributes();
        if (
            $attributes === null
            || CargoType::tryFrom($cargoType)?->isCustomizable() !== true
        ) {
            return [];
        }

        $entries = $this->resolvePackageEntries($request, $order);
        if ($entries === []) {
            return [];
        }

        $units = [];
        $weightOnlyWeight = 0.0;
        $weightOnlyDeclaredCost = 0.0;
        $hasWeightOnly = false;

        foreach ($entries as $entry) {
            $qty = $entry['qty'];
            $weight = $this->weightConverter->toKg($entry['weight'], $storeId);
            $declaredCost = $this->currencyConverter->toUah($entry['base_price'], $storeId);
            $product = $entry['product'];
            $dimensions = $product instanceof DataObject
                ? $this->dimensionResolver->resolve($product, $attributes)
                : null;

            if ($dimensions === null) {
                $weightOnlyWeight += $weight * $qty;
                $weightOnlyDeclaredCost += $declaredCost * $qty;
                $hasWeightOnly = true;
                continue;
            }

            $projectedCount = count($units) + $qty + ($hasWeightOnly ? 1 : 0);
            if ($projectedCount > CargoUnitResolver::MAX_DETAILED_UNITS) {
                $this->logger->warning(sprintf(
                    'SAT Shipping: waybill package exceeds %d detailed cargo units; falling back to single unit.',
                    CargoUnitResolver::MAX_DETAILED_UNITS
                ));

                return [];
            }

            $data = [
                'weight' => $weight,
                'declaredCost' => $declaredCost,
                'cargoType' => $cargoType,
                'description' => $description,
                'length' => $dimensions->length,
                'width' => $dimensions->width,
                'height' => $dimensions->height,
            ];

            for ($i = 0; $i < $qty; $i++) {
                $units[] = $this->cargoUnitFactory->create($data);
            }
        }

        if ($hasWeightOnly) {
            if (count($units) + 1 > CargoUnitResolver::MAX_DETAILED_UNITS) {
                $this->logger->warning(sprintf(
                    'SAT Shipping: waybill package exceeds %d detailed cargo units; falling back to single unit.',
                    CargoUnitResolver::MAX_DETAILED_UNITS
                ));

                return [];
            }

            $units[] = $this->cargoUnitFactory->create([
                'weight' => $weightOnlyWeight,
                'declaredCost' => $weightOnlyDeclaredCost,
                'cargoType' => $cargoType,
                'description' => $description,
            ]);
        }

        return $units;
    }

    /**
     * @param Request $request
     * @param Order $order
     * @return array<int, array{qty: int, weight: float, base_price: float, product: mixed}>
     */
    private function resolvePackageEntries(Request $request, Order $order): array
    {
        $packageItems = $request->getPackageItems();
        $allOrderItems = $order->getAllItems();

        if (is_array($packageItems) && $packageItems !== []) {
            $itemsById = [];
            foreach ($allOrderItems as $orderItem) {
                $itemsById[(int)$orderItem->getItemId()] = $orderItem;
            }

            $entries = [];
            foreach ($packageItems as $orderItemId => $packageItem) {
                if (!is_array($packageItem)) {
                    continue;
                }

                $orderItem = $itemsById[(int)$orderItemId] ?? null;
                if (!$orderItem instanceof OrderItem || $orderItem->getIsVirtual()) {
                    continue;
                }

                $qty = (int)ceil((float)($packageItem['qty'] ?? 0));
                if ($qty <= 0) {
                    continue;
                }

                $entries[] = [
                    'qty' => $qty,
                    'weight' => (float)($packageItem['weight'] ?? $orderItem->getWeight()),
                    'base_price' => max(0.0, (float)$orderItem->getBasePrice()),
                    'product' => $this->resolveDimensionProduct($orderItem),
                ];
            }

            return $entries;
        }

        $entries = [];
        foreach ($allOrderItems as $item) {
            if ($item->getChildrenItems() !== [] || $item->getIsVirtual()) {
                continue;
            }

            $qty = (int)ceil((float)$item->getQtyOrdered());
            if ($qty <= 0) {
                $qty = 1;
            }

            $parent = $item->getParentItem();
            $basePrice = $parent instanceof OrderItem && $parent->getProductType() === self::CONFIGURABLE_TYPE
                ? max(0.0, (float)$parent->getBasePrice())
                : max(0.0, (float)$item->getBasePrice());

            $entries[] = [
                'qty' => $qty,
                'weight' => (float)$item->getWeight(),
                'base_price' => $basePrice,
                'product' => $item->getProduct(),
            ];
        }

        return $entries;
    }

    /**
     * @param OrderItem $item
     * @return mixed
     */
    private function resolveDimensionProduct(OrderItem $item): mixed
    {
        $children = $item->getChildrenItems();
        if ($children !== []) {
            $firstChild = reset($children);
            if ($firstChild instanceof OrderItem) {
                return $firstChild->getProduct();
            }
        }

        return $item->getProduct();
    }

    /**
     * @param Request $request
     * @param Order $order
     * @param int|null $storeId
     * @return float
     */
    private function resolvePackageDeclaredCost(Request $request, Order $order, ?int $storeId): float
    {
        $packageParams = $request->getPackageParams();
        $customsValue = (float)($packageParams?->getData('customs_value') ?? 0);

        return $customsValue > 0
            ? $this->currencyConverter->toUah($customsValue, $storeId, $order->getOrderCurrencyCode())
            : $this->currencyConverter->toUah((float)$order->getBaseSubtotal(), $storeId);
    }

    /**
     * @param DataObject|null $packageParams
     * @return Dimensions|null
     */
    private function resolvePopupDimensions(?DataObject $packageParams): ?Dimensions
    {
        $unit = $packageParams?->getData('dimension_units');
        $unit = is_string($unit) ? $unit : null;

        $values = [];
        foreach (Dimensions::FIELDS as $field) {
            $value = $packageParams?->getData($field);
            if (!is_numeric($value) || (float)$value <= 0) {
                return null;
            }

            $values[$field] = $this->lengthConverter->toCm((float)$value, $unit);
        }

        return $this->dimensionsFactory->create($values);
    }
}
