<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Request;

use Krombox\SatShipping\Api\Data\Request\BranchRequestInterface;

class BranchRequest implements BranchRequestInterface
{
    /**
     * @param string|null $language
     * @param string|null $searchString
     * @param string|null $ref
     */
    public function __construct(
        private readonly ?string $language = null,
        private readonly ?string $searchString = null,
        private readonly ?string $ref = null
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getLanguage(): ?string
    {
        return $this->language;
    }

    /**
     * @inheritdoc
     */
    public function getSearchString(): ?string
    {
        return $this->searchString;
    }

    /**
     * @inheritdoc
     */
    public function getRef(): ?string
    {
        return $this->ref;
    }
}
