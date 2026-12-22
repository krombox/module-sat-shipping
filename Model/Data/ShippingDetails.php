<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Data;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;

class ShippingDetails implements ShippingDetailsInterface
{
    /**
     * @param string|null $cityRef
     * @param string|null $branchRef
     * @param string|null $doorAddress
     */
    public function __construct(
        private ?string $cityRef = null,
        private ?string $branchRef = null,
        private ?string $doorAddress = null
    ) {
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
    public function setCityRef(?string $cityRef): self
    {
        $this->cityRef = $cityRef;

        return $this;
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
    public function setBranchRef(?string $branchRef): self
    {
        $this->branchRef = $branchRef;

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function getDoorAddress(): ?string
    {
        return $this->doorAddress;
    }

    /**
     * @inheritdoc
     */
    public function setDoorAddress(?string $doorAddress): self
    {
        $this->doorAddress = $doorAddress;

        return $this;
    }
}
