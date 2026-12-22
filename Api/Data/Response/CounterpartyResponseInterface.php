<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data\Response;

interface CounterpartyResponseInterface
{
    /**
     * @return string
     */
    public function getRef(): string;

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
     * @return string
     */
    public function getAddress(): string;
}
