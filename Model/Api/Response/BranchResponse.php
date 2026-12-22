<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Response;

use Krombox\SatShipping\Api\Data\Response\BranchResponseInterface;
use Magento\Framework\DataObject;

class BranchResponse extends DataObject implements BranchResponseInterface
{
    /**
     * @inheritdoc
     */
    public function getRef(): string
    {
        return (string)$this->getData(self::REF);
    }

    /**
     * @inheritdoc
     */
    public function setRef(string $ref): self
    {
        return $this->setData(self::REF, $ref);
    }

    /**
     * @inheritdoc
     */
    public function getCityRef(): string
    {
        return (string)$this->getData(self::CITY_REF);
    }

    /**
     * @inheritdoc
     */
    public function setCityRef(string $cityRef): self
    {
        return $this->setData(self::CITY_REF, $cityRef);
    }

    /**
     * @inheritdoc
     */
    public function getDescription(): string
    {
        return (string)$this->getData(self::DESCRIPTION);
    }

    /**
     * @inheritdoc
     */
    public function setDescription(string $description): self
    {
        return $this->setData(self::DESCRIPTION, $description);
    }

    /**
     * @inheritdoc
     */
    public function getNumber(): ?string
    {
        $value = $this->getData(self::NUMBER);

        return $value !== null ? (string)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setNumber(?string $number): self
    {
        return $this->setData(self::NUMBER, $number);
    }

    /**
     * @inheritdoc
     */
    public function getAddress(): ?string
    {
        $value = $this->getData(self::ADDRESS);

        return $value !== null ? (string)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setAddress(?string $address): self
    {
        return $this->setData(self::ADDRESS, $address);
    }

    /**
     * @inheritdoc
     */
    public function getPhone(): ?string
    {
        $value = $this->getData(self::PHONE);

        return $value !== null ? (string)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setPhone(?string $phone): self
    {
        return $this->setData(self::PHONE, $phone);
    }

    /**
     * @inheritdoc
     */
    public function getDeliveryPhone(): ?string
    {
        $value = $this->getData(self::DELIVERY_PHONE);

        return $value !== null ? (string)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setDeliveryPhone(?string $deliveryPhone): self
    {
        return $this->setData(self::DELIVERY_PHONE, $deliveryPhone);
    }

    /**
     * @inheritdoc
     */
    public function getEmail(): ?string
    {
        $value = $this->getData(self::EMAIL);

        return $value !== null ? (string)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setEmail(?string $email): self
    {
        return $this->setData(self::EMAIL, $email);
    }

    /**
     * @inheritdoc
     */
    public function getLatitude(): ?float
    {
        $value = $this->getData(self::LATITUDE);

        return is_numeric($value) ? (float)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setLatitude(?float $latitude): self
    {
        return $this->setData(self::LATITUDE, $latitude);
    }

    /**
     * @inheritdoc
     */
    public function getLongitude(): ?float
    {
        $value = $this->getData(self::LONGITUDE);

        return is_numeric($value) ? (float)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setLongitude(?float $longitude): self
    {
        return $this->setData(self::LONGITUDE, $longitude);
    }

    /**
     * @inheritdoc
     */
    public function getOwner(): ?string
    {
        $value = $this->getData(self::OWNER);

        return $value !== null ? (string)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setOwner(?string $owner): self
    {
        return $this->setData(self::OWNER, $owner);
    }

    /**
     * @inheritdoc
     */
    public function getSchedule(): array
    {
        $value = $this->getData(self::SCHEDULE);

        return is_array($value) ? $value : [];
    }

    /**
     * @inheritdoc
     */
    public function setSchedule(array $schedule): self
    {
        return $this->setData(self::SCHEDULE, $schedule);
    }

    /**
     * @inheritdoc
     */
    public function getLimits(): array
    {
        $value = $this->getData(self::LIMITS);

        return is_array($value) ? $value : [];
    }

    /**
     * @inheritdoc
     */
    public function setLimits(array $limits): self
    {
        return $this->setData(self::LIMITS, $limits);
    }

    /**
     * @inheritdoc
     */
    public function getDeliveryLimits(): array
    {
        $value = $this->getData(self::DELIVERY_LIMITS);

        return is_array($value) ? $value : [];
    }

    /**
     * @inheritdoc
     */
    public function setDeliveryLimits(array $deliveryLimits): self
    {
        return $this->setData(self::DELIVERY_LIMITS, $deliveryLimits);
    }
}
