<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data\Request;

interface BranchRequestInterface
{
    public const LANGUAGE = 'language';
    public const SEARCH_STRING = 'searchString';
    public const REF = 'ref';

    /**
     * @return string|null
     */
    public function getLanguage(): ?string;

    /**
     * @return string|null
     */
    public function getSearchString(): ?string;

    /**
     * @return string|null
     */
    public function getRef(): ?string;
}
