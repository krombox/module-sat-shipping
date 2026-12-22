<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data;

interface BranchInterface extends BranchOptionInterface
{
    public const ID = 'id';
    public const CITY_REF = 'city_ref';
    public const PHONE = 'phone';
    public const DELIVERY_PHONE = 'delivery_phone';
    public const EMAIL = 'email';
    public const LATITUDE = 'latitude';
    public const LONGITUDE = 'longitude';
    public const OWNER = 'owner';
    public const SCHEDULE = 'schedule';
    public const LIMITS = 'limits';
    public const DELIVERY_LIMITS = 'delivery_limits';
    public const IS_ACTIVE = 'is_active';
    public const UPDATED_AT = 'updated_at';

    /**
     * @return int|null
     */
    public function getId(): ?int;

    /**
     * @param int $id
     * @return self
     */
    public function setId($id): self;

    /**
     * @return string
     */
    public function getCityRef(): string;

    /**
     * @param string $cityRef
     * @return self
     */
    public function setCityRef(string $cityRef): self;

    /**
     * @return string|null
     */
    public function getPhone(): ?string;

    /**
     * @param string|null $phone
     * @return self
     */
    public function setPhone(?string $phone): self;

    /**
     * @return string|null
     */
    public function getDeliveryPhone(): ?string;

    /**
     * @param string|null $deliveryPhone
     * @return self
     */
    public function setDeliveryPhone(?string $deliveryPhone): self;

    /**
     * @return string|null
     */
    public function getEmail(): ?string;

    /**
     * @param string|null $email
     * @return self
     */
    public function setEmail(?string $email): self;

    /**
     * @return float|null
     */
    public function getLatitude(): ?float;

    /**
     * @param float|null $latitude
     * @return self
     */
    public function setLatitude(?float $latitude): self;

    /**
     * @return float|null
     */
    public function getLongitude(): ?float;

    /**
     * @param float|null $longitude
     * @return self
     */
    public function setLongitude(?float $longitude): self;

    /**
     * @return string|null
     */
    public function getOwner(): ?string;

    /**
     * @param string|null $owner
     * @return self
     */
    public function setOwner(?string $owner): self;

    /**
     * @return string|null
     */
    public function getSchedule(): ?string;

    /**
     * @param string|null $schedule
     * @return self
     */
    public function setSchedule(?string $schedule): self;

    /**
     * @return string|null
     */
    public function getLimits(): ?string;

    /**
     * @param string|null $limits
     * @return self
     */
    public function setLimits(?string $limits): self;

    /**
     * @return string|null
     */
    public function getDeliveryLimits(): ?string;

    /**
     * @param string|null $deliveryLimits
     * @return self
     */
    public function setDeliveryLimits(?string $deliveryLimits): self;

    /**
     * @return bool
     */
    public function getIsActive(): bool;

    /**
     * @param bool $isActive
     * @return self
     */
    public function setIsActive(bool $isActive): self;

    /**
     * @return string|null
     */
    public function getUpdatedAt(): ?string;

    /**
     * @param string $updatedAt
     * @return self
     */
    public function setUpdatedAt(string $updatedAt): self;
}
