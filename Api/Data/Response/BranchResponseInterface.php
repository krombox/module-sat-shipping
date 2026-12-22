<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data\Response;

interface BranchResponseInterface
{
    public const REF = 'ref';
    public const CITY_REF = 'cityRef';
    public const DESCRIPTION = 'description';
    public const NUMBER = 'number';
    public const ADDRESS = 'address';
    public const PHONE = 'phone';
    public const DELIVERY_PHONE = 'deliveryPhone';
    public const EMAIL = 'email';
    public const LATITUDE = 'latitude';
    public const LONGITUDE = 'longitude';
    public const OWNER = 'owner';
    public const SCHEDULE = 'schedule';
    public const LIMITS = 'limits';
    public const DELIVERY_LIMITS = 'deliveryLimits';

    /**
     * @return string
     */
    public function getRef(): string;

    /**
     * @param string $ref
     * @return $this
     */
    public function setRef(string $ref): self;

    /**
     * @return string
     */
    public function getCityRef(): string;

    /**
     * @param string $cityRef
     * @return $this
     */
    public function setCityRef(string $cityRef): self;

    /**
     * @return string
     */
    public function getDescription(): string;

    /**
     * @param string $description
     * @return $this
     */
    public function setDescription(string $description): self;

    /**
     * @return string|null
     */
    public function getNumber(): ?string;

    /**
     * @param string|null $number
     * @return $this
     */
    public function setNumber(?string $number): self;

    /**
     * @return string|null
     */
    public function getAddress(): ?string;

    /**
     * @param string|null $address
     * @return $this
     */
    public function setAddress(?string $address): self;

    /**
     * @return string|null
     */
    public function getPhone(): ?string;

    /**
     * @param string|null $phone
     * @return $this
     */
    public function setPhone(?string $phone): self;

    /**
     * @return string|null
     */
    public function getDeliveryPhone(): ?string;

    /**
     * @param string|null $deliveryPhone
     * @return $this
     */
    public function setDeliveryPhone(?string $deliveryPhone): self;

    /**
     * @return string|null
     */
    public function getEmail(): ?string;

    /**
     * @param string|null $email
     * @return $this
     */
    public function setEmail(?string $email): self;

    /**
     * @return float|null
     */
    public function getLatitude(): ?float;

    /**
     * @param float|null $latitude
     * @return $this
     */
    public function setLatitude(?float $latitude): self;

    /**
     * @return float|null
     */
    public function getLongitude(): ?float;

    /**
     * @param float|null $longitude
     * @return $this
     */
    public function setLongitude(?float $longitude): self;

    /**
     * @return string|null
     */
    public function getOwner(): ?string;

    /**
     * @param string|null $owner
     * @return $this
     */
    public function setOwner(?string $owner): self;

    /**
     * @return array<string, mixed>
     */
    public function getSchedule(): array;

    /**
     * @param array<string, mixed> $schedule
     * @return $this
     */
    public function setSchedule(array $schedule): self;

    /**
     * @return array<string, mixed>
     */
    public function getLimits(): array;

    /**
     * @param array<string, mixed> $limits
     * @return $this
     */
    public function setLimits(array $limits): self;

    /**
     * @return array<string, mixed>
     */
    public function getDeliveryLimits(): array;

    /**
     * @param array<string, mixed> $deliveryLimits
     * @return $this
     */
    public function setDeliveryLimits(array $deliveryLimits): self;
}
