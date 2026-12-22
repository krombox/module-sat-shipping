<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Convert;

use Krombox\SatShipping\Api\Data\Request\TownRequestInterface;

class TownRequestToQueryParams
{
    /**
     * @param TownRequestInterface $request
     * @return array<string, string>
     */
    public function execute(TownRequestInterface $request): array
    {
        $limit = $request->getLimit();

        return array_filter(
            [
                TownRequestInterface::LANGUAGE => $request->getLanguage(),
                TownRequestInterface::SEARCH_STRING => $request->getSearchString(),
                TownRequestInterface::RSP => $request->getRsp(),
                TownRequestInterface::REF => $request->getRef(),
                TownRequestInterface::LIMIT => $limit !== null && $limit > 0 ? (string)$limit : null,
            ],
            static fn(?string $value): bool => $value !== null && $value !== ''
        );
    }
}
