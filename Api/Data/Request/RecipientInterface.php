<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data\Request;

interface RecipientInterface
{
    /**
     * @return bool
     */
    public function isDeliveryToDoors(): bool;

    /**
     * @return string|null
     */
    public function getBranchRef(): ?string;

    /**
     * @return string|null
     */
    public function getCityRef(): ?string;

    /**
     * @return string|null
     */
    public function getAddress(): ?string;

    /**
     * @return string|null
     */
    public function getRef(): ?string;

    /**
     * @return string|null
     */
    public function getPhone(): ?string;

    /**
     * @return string|null
     */
    public function getContactName(): ?string;
}
