<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data;

interface CityInterface extends CityOptionInterface
{
    public const ID = 'id';
    public const RSP_REF = 'rsp_ref';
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
     * @return string|null
     */
    public function getRspRef(): ?string;

    /**
     * @param string|null $rspRef
     * @return self
     */
    public function setRspRef(?string $rspRef): self;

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
