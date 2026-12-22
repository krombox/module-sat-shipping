<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data;

interface BranchOptionInterface
{
    public const REF = 'ref';
    public const DESCRIPTION = 'description';
    public const ADDRESS = 'address';
    public const NUMBER = 'number';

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
    public function getAddress(): string;

    /**
     * @param string $address
     * @return self
     */
    public function setAddress(string $address): self;

    /**
     * @return string
     */
    public function getNumber(): string;

    /**
     * @param string $number
     * @return self
     */
    public function setNumber(string $number): self;
}
