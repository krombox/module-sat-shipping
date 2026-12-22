<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Request;

use Krombox\SatShipping\Api\Data\Request\SenderInterface;

class Sender implements SenderInterface
{
    /**
     * @param string $city
     * @param bool $fromDoors
     * @param string|null $address
     * @param string|null $branchRef
     */
    public function __construct(
        private readonly string $city,
        private readonly bool $fromDoors,
        private readonly ?string $address = null,
        private readonly ?string $branchRef = null
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getCity(): string
    {
        return $this->city;
    }

    /**
     * @inheritdoc
     */
    public function isFromDoors(): bool
    {
        return $this->fromDoors;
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
    public function getBranchRef(): ?string
    {
        return $this->branchRef;
    }
}
