<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Service;

use Krombox\SatShipping\Api\BranchSearchInterface;
use Krombox\SatShipping\Api\Data\BranchOptionInterface;
use Magento\Framework\Reflection\DataObjectProcessor;

class BranchOptionsProvider
{
    /**
     * @param BranchSearchInterface $branchSearch
     * @param DataObjectProcessor $dataObjectProcessor
     */
    public function __construct(
        private readonly BranchSearchInterface $branchSearch,
        private readonly DataObjectProcessor $dataObjectProcessor
    ) {
    }

    /**
     * @param string|null $cityRef
     * @return array<int, array<string, mixed>>
     */
    public function getByCityRef(?string $cityRef): array
    {
        $cityRef = trim((string)$cityRef);
        if ($cityRef === '') {
            return [];
        }

        $result = [];
        foreach ($this->branchSearch->getByCityRef($cityRef) as $branch) {
            $result[] = $this->dataObjectProcessor->buildOutputDataArray($branch, BranchOptionInterface::class);
        }

        return $result;
    }
}
