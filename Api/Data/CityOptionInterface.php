<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data;

interface CityOptionInterface
{
    public const REF = 'ref';
    public const DESCRIPTION = 'description';
    public const REGION = 'region';
    public const DISTRICT = 'district';
    public const HAS_BRANCH = 'has_branch';
    public const HAS_DOOR_DELIVERY = 'has_door_delivery';

    /**
     * @return string
     */
    public function getRef(): string;

    /**
     * @param string $ref
     * @return self
     */
    public function setRef(string $ref): self;

    /**
     * @return string
     */
    public function getDescription(): string;

    /**
     * @param string $description
     * @return self
     */
    public function setDescription(string $description): self;

    /**
     * @return string
     */
    public function getRegion(): string;

    /**
     * @param string $region
     * @return self
     */
    public function setRegion(string $region): self;

    /**
     * @return string
     */
    public function getDistrict(): string;

    /**
     * @param string $district
     * @return self
     */
    public function setDistrict(string $district): self;

    /**
     * @return bool
     */
    public function getHasBranch(): bool;

    /**
     * @param bool $hasBranch
     * @return self
     */
    public function setHasBranch(bool $hasBranch): self;

    /**
     * @return bool
     */
    public function getHasDoorDelivery(): bool;

    /**
     * @param bool $hasDoorDelivery
     * @return self
     */
    public function setHasDoorDelivery(bool $hasDoorDelivery): self;
}
