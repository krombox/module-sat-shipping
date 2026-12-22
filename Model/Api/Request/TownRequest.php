<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Request;

use Krombox\SatShipping\Api\Data\Request\TownRequestInterface;

class TownRequest implements TownRequestInterface
{
    /**
     * @param string|null $language
     * @param string|null $searchString
     * @param string|null $rsp
     * @param string|null $ref
     * @param int|null $limit
     */
    public function __construct(
        private readonly ?string $language = null,
        private readonly ?string $searchString = null,
        private readonly ?string $rsp = null,
        private readonly ?string $ref = null,
        private readonly ?int $limit = null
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
    public function getRsp(): ?string
    {
        return $this->rsp;
    }

    /**
     * @inheritdoc
     */
    public function getRef(): ?string
    {
        return $this->ref;
    }

    /**
     * @inheritdoc
     */
    public function getLimit(): ?int
    {
        return $this->limit;
    }
}
