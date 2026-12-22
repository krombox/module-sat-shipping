<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Response;

use Krombox\SatShipping\Api\Data\Response\WaybillResponseInterface;

class WaybillResponse implements WaybillResponseInterface
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        private readonly array $data = []
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getNumber(): string
    {
        return (string)($this->data['number'] ?? '');
    }

    /**
     * @inheritdoc
     */
    public function getRef(): string
    {
        return (string)($this->data['ref'] ?? '');
    }

    /**
     * @inheritdoc
     */
    public function getRawData(): array
    {
        return $this->data;
    }
}
