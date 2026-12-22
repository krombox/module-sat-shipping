<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data\Response;

interface WaybillResponseInterface
{
    /**
     * @return string
     */
    public function getNumber(): string;

    /**
     * @return string
     */
    public function getRef(): string;

    /**
     * @return array<string, mixed>
     */
    public function getRawData(): array;
}
