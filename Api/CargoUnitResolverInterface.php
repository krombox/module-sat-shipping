<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api;

use Krombox\SatShipping\Api\Data\Request\CargoUnitInterface;
use Magento\Quote\Model\Quote\Address\RateRequest;

interface CargoUnitResolverInterface
{
    /**
     * @param RateRequest $request
     * @param int|null $storeId
     * @return CargoUnitInterface[]
     */
    public function resolve(RateRequest $request, ?int $storeId = null): array;
}
