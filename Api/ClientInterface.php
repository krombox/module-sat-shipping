<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api;

use Krombox\SatShipping\Api\Data\Request\BranchRequestInterface;
use Krombox\SatShipping\Api\Data\Request\CalculateRequestInterface;
use Krombox\SatShipping\Api\Data\Request\CounterpartyListRequestInterface;
use Krombox\SatShipping\Api\Data\Request\CounterpartySaveRequestInterface;
use Krombox\SatShipping\Api\Data\Request\TownRequestInterface;
use Krombox\SatShipping\Api\Data\Request\WaybillRequestInterface;
use Krombox\SatShipping\Api\Data\Response\BranchResponseInterface;
use Krombox\SatShipping\Api\Data\Response\CalculationResponseInterface;
use Krombox\SatShipping\Api\Data\Response\CounterpartyResponseInterface;
use Krombox\SatShipping\Api\Data\Response\TownResponseInterface;
use Krombox\SatShipping\Api\Data\Response\WaybillResponseInterface;

/**
 * SAT Shipping API client contract
 */
interface ClientInterface
{
    /**
     * Calculate shipment cost for a single request item
     *
     * @param CalculateRequestInterface $request
     * @param int|null $storeId
     * @return CalculationResponseInterface
     * @throws \Krombox\SatShipping\Exception\ApiException
     */
    public function calculate(CalculateRequestInterface $request, ?int $storeId = null): CalculationResponseInterface;

    /**
     * Fetch SAT branches (getRsp)
     *
     * @param BranchRequestInterface|null $request
     * @param int|null $storeId
     * @return BranchResponseInterface[]
     * @throws \Krombox\SatShipping\Exception\ApiException
     */
    public function getBranches(?BranchRequestInterface $request = null, ?int $storeId = null): array;

    /**
     * Fetch SAT settlements/towns (getTowns)
     *
     * @param TownRequestInterface $request
     * @param int|null $storeId
     * @return TownResponseInterface[]
     * @throws \Krombox\SatShipping\Exception\ApiException
     */
    public function getTowns(TownRequestInterface $request, ?int $storeId = null): array;

    /**
     * Create waybill (ННВ / TTN) via SAT API
     *
     * @param WaybillRequestInterface $request
     * @param int|null $storeId
     * @return WaybillResponseInterface
     * @throws \Krombox\SatShipping\Exception\ApiException
     */
    public function createWaybill(WaybillRequestInterface $request, ?int $storeId = null): WaybillResponseInterface;

    /**
     * Fetch printable PDF sticker for a created waybill
     *
     * @param string $ref
     * @param int|null $storeId
     * @return string raw PDF binary
     * @throws \Krombox\SatShipping\Exception\ApiException
     */
    public function printWaybillLabel(string $ref, ?int $storeId = null): string;

    /**
     * Fetch SAT counterparties (catalogs/Counterparty/json/list)
     *
     * @param CounterpartyListRequestInterface|null $request
     * @param int|null $storeId
     * @return CounterpartyResponseInterface[]
     * @throws \Krombox\SatShipping\Exception\ApiException
     */
    public function getCounterparties(?CounterpartyListRequestInterface $request = null, ?int $storeId = null): array;

    /**
     * Save SAT counterparty (catalogs/Counterparty/json/save)
     *
     * @param CounterpartySaveRequestInterface $request
     * @param int|null $storeId
     * @return CounterpartyResponseInterface
     * @throws \Krombox\SatShipping\Exception\ApiException
     */
    public function saveCounterparty(CounterpartySaveRequestInterface $request, ?int $storeId = null): CounterpartyResponseInterface;
}
