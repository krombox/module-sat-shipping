<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api;

use Krombox\SatShipping\Api\Data\Response\BranchResponseInterface;
use Krombox\SatShipping\Api\Data\Response\BranchResponseInterfaceFactory;
use Krombox\SatShipping\Api\Data\Response\CalculationResponseInterface;
use Krombox\SatShipping\Api\Data\Response\CalculationResponseInterfaceFactory;
use Krombox\SatShipping\Api\Data\Response\CounterpartyResponseInterface;
use Krombox\SatShipping\Api\Data\Response\CounterpartyResponseInterfaceFactory;
use Krombox\SatShipping\Api\Data\Response\TownResponseInterface;
use Krombox\SatShipping\Api\Data\Response\TownResponseInterfaceFactory;
use Krombox\SatShipping\Api\Data\Response\WaybillResponseInterface;
use Krombox\SatShipping\Api\Data\Response\WaybillResponseInterfaceFactory;

class ResponseMapper
{
    /**
     * @param BranchResponseInterfaceFactory $branchResponseFactory
     * @param TownResponseInterfaceFactory $townResponseFactory
     * @param CalculationResponseInterfaceFactory $calculationResponseFactory
     * @param WaybillResponseInterfaceFactory $waybillResponseFactory
     * @param CounterpartyResponseInterfaceFactory $counterpartyResponseFactory
     */
    public function __construct(
        private readonly BranchResponseInterfaceFactory $branchResponseFactory,
        private readonly TownResponseInterfaceFactory $townResponseFactory,
        private readonly CalculationResponseInterfaceFactory $calculationResponseFactory,
        private readonly WaybillResponseInterfaceFactory $waybillResponseFactory,
        private readonly CounterpartyResponseInterfaceFactory $counterpartyResponseFactory
    ) {
    }

    /**
     * @param array<int, mixed> $items
     * @return BranchResponseInterface[]
     */
    public function mapBranches(array $items): array
    {
        $result = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $normalized = $this->normalizeItem($item);
            if (($normalized[BranchResponseInterface::CITY_REF] ?? null) === null
                && is_array($item['town'] ?? null)
                && is_string($item['town']['ref'] ?? null)
            ) {
                $townRef = trim($item['town']['ref']);
                $normalized[BranchResponseInterface::CITY_REF] = $townRef !== '' ? $townRef : null;
            }

            if (is_array($normalized[BranchResponseInterface::SCHEDULE] ?? null)) {
                $normalized[BranchResponseInterface::SCHEDULE] = $this->normalizeSchedule(
                    $normalized[BranchResponseInterface::SCHEDULE]
                );
            }

            $branch = $this->branchResponseFactory->create(['data' => $normalized]);
            if ($branch->getRef() === '' || $branch->getCityRef() === '' || $branch->getDescription() === '') {
                continue;
            }

            $result[] = $branch;
        }

        return $result;
    }

    /**
     * @param array<int, mixed> $items
     * @return TownResponseInterface[]
     */
    public function mapTowns(array $items): array
    {
        $result = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $normalized = $this->normalizeItem($item);
            if (($normalized[TownResponseInterface::RSP_REF] ?? null) === null
                && is_array($item['mainRsp'] ?? null)
                && is_string($item['mainRsp']['ref'] ?? null)
            ) {
                $rspRef = trim($item['mainRsp']['ref']);
                $normalized[TownResponseInterface::RSP_REF] = $rspRef !== '' ? $rspRef : null;
            }

            $town = $this->townResponseFactory->create(['data' => $normalized]);
            if ($town->getRef() === '' || $town->getDescription() === '') {
                continue;
            }

            $result[] = $town;
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function normalizeItem(array $item): array
    {
        $normalized = [];
        foreach ($item as $key => $value) {
            if (is_string($value)) {
                $trimmed = trim($value);
                $normalized[$key] = $trimmed !== '' ? $trimmed : null;
            } else {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $schedule
     * @return array<string, mixed>
     */
    private function normalizeSchedule(array $schedule): array
    {
        $normalized = [];
        foreach ($schedule as $day => $hours) {
            if (is_array($hours) && isset($hours['from'], $hours['to'])) {
                $normalized[$day] = sprintf('%s-%s', (string)$hours['from'], (string)$hours['to']);
            } else {
                $normalized[$day] = $hours;
            }
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $data
     * @return CalculationResponseInterface
     */
    public function mapCalculation(array $data): CalculationResponseInterface
    {
        return $this->calculationResponseFactory->create(['data' => $data]);
    }

    /**
     * @param array<string, mixed> $data
     * @return WaybillResponseInterface
     */
    public function mapWaybill(array $data): WaybillResponseInterface
    {
        return $this->waybillResponseFactory->create(['data' => $data]);
    }

    /**
     * @param array<string, mixed> $data
     * @return CounterpartyResponseInterface
     */
    public function mapCounterparty(array $data): CounterpartyResponseInterface
    {
        return $this->counterpartyResponseFactory->create(['data' => $data]);
    }

    /**
     * @param array<int, mixed> $items
     * @return CounterpartyResponseInterface[]
     */
    public function mapCounterparties(array $items): array
    {
        $result = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $counterparty = $this->mapCounterparty($item);
            if ($counterparty->getRef() === '') {
                continue;
            }

            $result[] = $counterparty;
        }

        return $result;
    }
}
