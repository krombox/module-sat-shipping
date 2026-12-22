<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data\Request;

interface SenderInterface
{
    /**
     * @return string
     */
    public function getCity(): string;

    /**
     * @return bool
     */
    public function isFromDoors(): bool;

    /**
     * @return string|null
     */
    public function getAddress(): ?string;

    /**
     * @return string|null
     */
    public function getBranchRef(): ?string;
}
