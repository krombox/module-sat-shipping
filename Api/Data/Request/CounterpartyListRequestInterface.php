<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data\Request;

interface CounterpartyListRequestInterface
{
    /**
     * @return string|null
     */
    public function getSearchString(): ?string;
}
