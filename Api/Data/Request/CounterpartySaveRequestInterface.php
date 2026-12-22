<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data\Request;

interface CounterpartySaveRequestInterface
{
    /**
     * @return string
     */
    public function getDescription(): string;

    /**
     * @return string
     */
    public function getPhone(): string;

    /**
     * @return string
     */
    public function getTown(): string;

    /**
     * @return string|null
     */
    public function getAddress(): ?string;

    /**
     * @return int
     */
    public function getCounterpartyType(): int;
}
