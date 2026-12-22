<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Request;

use Krombox\SatShipping\Api\Data\Request\CounterpartyListRequestInterface;

class CounterpartyListRequest implements CounterpartyListRequestInterface
{
    /**
     * @param string|null $searchString
     */
    public function __construct(
        private readonly ?string $searchString = null
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getSearchString(): ?string
    {
        return $this->searchString;
    }
}
