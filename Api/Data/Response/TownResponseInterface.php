<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data\Response;

interface TownResponseInterface
{
    public const REF = 'ref';
    public const DESCRIPTION = 'description';
    public const RSP_REF = 'rspRef';
    public const DISTRICT = 'district';
    public const REGION = 'region';
    public const SERVICES = 'services';
    public const RSP_LIST = 'rspList';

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
    public function getDescription(): string;

    /**
     * @param string $description
     * @return $this
     */
    public function setDescription(string $description): self;

    /**
     * @return string|null
     */
    public function getRspRef(): ?string;

    /**
     * @param string|null $rspRef
     * @return $this
     */
    public function setRspRef(?string $rspRef): self;

    /**
     * @return string|null
     */
    public function getDistrict(): ?string;

    /**
     * @param string|null $district
     * @return $this
     */
    public function setDistrict(?string $district): self;

    /**
     * @return string|null
     */
    public function getRegion(): ?string;

    /**
     * @param string|null $region
     * @return $this
     */
    public function setRegion(?string $region): self;

    /**
     * @return string[]
     */
    public function getServices(): array;

    /**
     * @param string[] $services
     * @return $this
     */
    public function setServices(array $services): self;

    /**
     * @return string[]
     */
    public function getRspList(): array;

    /**
     * @param string[] $rspList
     * @return $this
     */
    public function setRspList(array $rspList): self;
}
