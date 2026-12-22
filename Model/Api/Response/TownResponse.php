<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Response;

use Krombox\SatShipping\Api\Data\Response\TownResponseInterface;
use Magento\Framework\DataObject;

class TownResponse extends DataObject implements TownResponseInterface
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
    public function getDistrict(): ?string
    {
        $value = $this->getData(self::DISTRICT);

        return $value !== null ? (string)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setDistrict(?string $district): self
    {
        return $this->setData(self::DISTRICT, $district);
    }

    /**
     * @inheritdoc
     */
    public function getRegion(): ?string
    {
        $value = $this->getData(self::REGION);

        return $value !== null ? (string)$value : null;
    }

    /**
     * @inheritdoc
     */
    public function setRegion(?string $region): self
    {
        return $this->setData(self::REGION, $region);
    }

    /**
     * @inheritdoc
     */
    public function getServices(): array
    {
        $value = $this->getData(self::SERVICES);

        return is_array($value) ? $value : [];
    }

    /**
     * @inheritdoc
     */
    public function setServices(array $services): self
    {
        return $this->setData(self::SERVICES, $services);
    }

    /**
     * @inheritdoc
     */
    public function getRspList(): array
    {
        $value = $this->getData(self::RSP_LIST);

        return is_array($value) ? $value : [];
    }

    /**
     * @inheritdoc
     */
    public function setRspList(array $rspList): self
    {
        return $this->setData(self::RSP_LIST, $rspList);
    }
}
