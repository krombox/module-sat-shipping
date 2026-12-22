<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Convert;

use Krombox\SatShipping\Api\Data\Request\BranchRequestInterface;

class BranchRequestToQueryParams
{
    /**
     * @param BranchRequestInterface $request
     * @return array<string, string>
     */
    public function execute(BranchRequestInterface $request): array
    {
        return array_filter(
            [
                BranchRequestInterface::LANGUAGE => $request->getLanguage(),
                BranchRequestInterface::SEARCH_STRING => $request->getSearchString(),
                BranchRequestInterface::REF => $request->getRef(),
            ],
            static fn(?string $value): bool => $value !== null && $value !== ''
        );
    }
}
