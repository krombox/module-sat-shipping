<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data\Request;

interface TownRequestInterface
{
    public const LANGUAGE = 'language';
    public const SEARCH_STRING = 'searchString';
    public const RSP = 'rsp';
    public const REF = 'ref';
    public const LIMIT = 'limit';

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
    public function getRsp(): ?string;

    /**
     * @return string|null
     */
    public function getRef(): ?string;

    /**
     * @return int|null
     */
    public function getLimit(): ?int;
}
