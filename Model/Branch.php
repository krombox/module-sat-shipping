<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model;

use Krombox\SatShipping\Api\Data\BranchInterface;
use Krombox\SatShipping\Model\ResourceModel\Branch as BranchResource;
use Magento\Framework\Model\AbstractModel;

class Branch extends AbstractModel implements BranchInterface
{
    /**
     * @var string
     */
    protected $_idFieldName = self::ID;

    /**
     * @inheritdoc
     */
    protected function _construct(): void
    {
        $this->_init(BranchResource::class);
    }

    /**
     * @inheritdoc
     */
    public function getId(): ?int
    {
        $id = $this->getData(self::ID);

        return $id !== null ? (int)$id : null;
    }

    /**
     * @inheritdoc
     */
    public function setId($id): self
    {
        return $this->setData(self::ID, (int)$id);
    }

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
    public function getNumber(): string
    {
        return (string)$this->getData(self::NUMBER);
    }

    /**
     * @inheritdoc
     */
    public function setNumber(string $number): self
    {
        return $this->setData(self::NUMBER, $number);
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
    public function getAddress(): string
    {
        return (string)$this->getData(self::ADDRESS);
    }

    /**
     * @inheritdoc
     */
    public function setAddress(string $address): self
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

        return $value !== null ? (float)$value : null;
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

        return $value !== null ? (float)$value : null;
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
    public function getSchedule(): ?string
    {
        $value = $this->getData(self::SCHEDULE);

        return $value !== null ? (string)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setSchedule(?string $schedule): self
    {
        return $this->setData(self::SCHEDULE, $schedule);
    }

    /**
     * @inheritdoc
     */
    public function getLimits(): ?string
    {
        $value = $this->getData(self::LIMITS);

        return $value !== null ? (string)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setLimits(?string $limits): self
    {
        return $this->setData(self::LIMITS, $limits);
    }

    /**
     * @inheritdoc
     */
    public function getDeliveryLimits(): ?string
    {
        $value = $this->getData(self::DELIVERY_LIMITS);

        return $value !== null ? (string)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setDeliveryLimits(?string $deliveryLimits): self
    {
        return $this->setData(self::DELIVERY_LIMITS, $deliveryLimits);
    }

    /**
     * @inheritdoc
     */
    public function getIsActive(): bool
    {
        return (bool)$this->getData(self::IS_ACTIVE);
    }

    /**
     * @inheritdoc
     */
    public function setIsActive(bool $isActive): self
    {
        return $this->setData(self::IS_ACTIVE, $isActive);
    }

    /**
     * @inheritdoc
     */
    public function getUpdatedAt(): ?string
    {
        $value = $this->getData(self::UPDATED_AT);

        return $value !== null ? (string)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setUpdatedAt(string $updatedAt): self
    {
        return $this->setData(self::UPDATED_AT, $updatedAt);
    }
}
