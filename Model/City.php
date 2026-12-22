<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model;

use Krombox\SatShipping\Api\Data\CityInterface;
use Krombox\SatShipping\Model\ResourceModel\City as CityResource;
use Magento\Framework\Model\AbstractModel;

class City extends AbstractModel implements CityInterface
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
        $this->_init(CityResource::class);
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
    public function getRspRef(): ?string
    {
        $value = $this->getData(self::RSP_REF);

        return $value !== null ? (string)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setRspRef(?string $rspRef): self
    {
        return $this->setData(self::RSP_REF, $rspRef);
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
    public function getDistrict(): string
    {
        return (string)$this->getData(self::DISTRICT);
    }

    /**
     * @inheritdoc
     */
    public function setDistrict(string $district): self
    {
        return $this->setData(self::DISTRICT, $district);
    }

    /**
     * @inheritdoc
     */
    public function getRegion(): string
    {
        return (string)$this->getData(self::REGION);
    }

    /**
     * @inheritdoc
     */
    public function setRegion(string $region): self
    {
        return $this->setData(self::REGION, $region);
    }

    /**
     * @inheritdoc
     */
    public function getHasBranch(): bool
    {
        return (bool)$this->getData(self::HAS_BRANCH);
    }

    /**
     * @inheritdoc
     */
    public function setHasBranch(bool $hasBranch): self
    {
        return $this->setData(self::HAS_BRANCH, $hasBranch);
    }

    /**
     * @inheritdoc
     */
    public function getHasDoorDelivery(): bool
    {
        return (bool)$this->getData(self::HAS_DOOR_DELIVERY);
    }

    /**
     * @inheritdoc
     */
    public function setHasDoorDelivery(bool $hasDoorDelivery): self
    {
        return $this->setData(self::HAS_DOOR_DELIVERY, $hasDoorDelivery);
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
