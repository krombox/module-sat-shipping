<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Request;

use Krombox\SatShipping\Api\Data\Request\RecipientInterface;

class Recipient implements RecipientInterface
{
    /**
     * @param bool $deliveryToDoors
     * @param string|null $branchRef
     * @param string|null $cityRef
     * @param string|null $address
     * @param string|null $ref
     * @param string|null $phone
     * @param string|null $contactName
     */
    public function __construct(
        private readonly bool $deliveryToDoors,
        private readonly ?string $branchRef = null,
        private readonly ?string $cityRef = null,
        private readonly ?string $address = null,
        private readonly ?string $ref = null,
        private readonly ?string $phone = null,
        private readonly ?string $contactName = null
    ) {
    }

    /**
     * @inheritdoc
     */
    public function isDeliveryToDoors(): bool
    {
        return $this->deliveryToDoors;
    }

    /**
     * @inheritdoc
     */
    public function getBranchRef(): ?string
    {
        return $this->branchRef;
    }

    /**
     * @inheritdoc
     */
    public function getCityRef(): ?string
    {
        return $this->cityRef;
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
    public function getRef(): ?string
    {
        return $this->ref;
    }

    /**
     * @inheritdoc
     */
    public function getPhone(): ?string
    {
        return $this->phone;
    }

    /**
     * @inheritdoc
     */
    public function getContactName(): ?string
    {
        return $this->contactName;
    }
}
