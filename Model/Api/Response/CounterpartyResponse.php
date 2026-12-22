<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Response;

use Krombox\SatShipping\Api\Data\Response\CounterpartyResponseInterface;

class CounterpartyResponse implements CounterpartyResponseInterface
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
    public function getRef(): string
    {
        return (string)($this->data['ref'] ?? '');
    }

    /**
     * @inheritdoc
     */
    public function getDescription(): string
    {
        return (string)($this->data['description'] ?? '');
    }

    /**
     * @inheritdoc
     */
    public function getPhone(): string
    {
        return (string)($this->data['phone'] ?? '');
    }

    /**
     * @inheritdoc
     */
    public function getTown(): string
    {
        return (string)($this->data['town'] ?? '');
    }

    /**
     * @inheritdoc
     */
    public function getAddress(): string
    {
        return (string)($this->data['address'] ?? '');
    }
}
