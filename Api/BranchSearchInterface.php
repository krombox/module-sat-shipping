<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api;

interface BranchSearchInterface
{
    /**
     * @param string $cityRef
     * @return \Krombox\SatShipping\Api\Data\BranchOptionInterface[]
     */
    public function getByCityRef(string $cityRef): array;
}
