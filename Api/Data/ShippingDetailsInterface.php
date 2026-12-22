<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data;

interface ShippingDetailsInterface
{
    public const CITY_REF = 'city_ref';
    public const BRANCH_REF = 'branch_ref';
    public const DOOR_ADDRESS = 'door_address';

    /**
     * @return string|null
     */
    public function getCityRef(): ?string;

    /**
     * @param string|null $cityRef
     * @return $this
     */
    public function setCityRef(?string $cityRef): self;

    /**
     * @return string|null
     */
    public function getBranchRef(): ?string;

    /**
     * @param string|null $branchRef
     * @return $this
     */
    public function setBranchRef(?string $branchRef): self;

    /**
     * @return string|null
     */
    public function getDoorAddress(): ?string;

    /**
     * @param string|null $doorAddress
     * @return $this
     */
    public function setDoorAddress(?string $doorAddress): self;
}
