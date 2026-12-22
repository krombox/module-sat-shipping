<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Request;

use Krombox\SatShipping\Api\Data\Request\CounterpartySaveRequestInterface;

class CounterpartySaveRequest implements CounterpartySaveRequestInterface
{
    private const DEFAULT_COUNTERPARTY_TYPE = 1;

    /**
     * @param string $description
     * @param string $phone
     * @param string $town
     * @param string|null $address
     * @param int $counterpartyType
     */
    public function __construct(
        private readonly string $description,
        private readonly string $phone,
        private readonly string $town,
        private readonly ?string $address = null,
        private readonly int $counterpartyType = self::DEFAULT_COUNTERPARTY_TYPE
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * @inheritdoc
     */
    public function getPhone(): string
    {
        return $this->phone;
    }

    /**
     * @inheritdoc
     */
    public function getTown(): string
    {
        return $this->town;
    }

    /**
     * @inheritdoc
     */
    public function getAddress(): ?string
    {
        return $this->address;
    }

    /**
     * @inheritdoc
     */
    public function getCounterpartyType(): int
    {
        return $this->counterpartyType;
    }
}
