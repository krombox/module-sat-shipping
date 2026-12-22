<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data\Request;

interface CalculateRequestInterface
{
    /**
     * @return SenderInterface
     */
    public function getSender(): SenderInterface;

    /**
     * @return RecipientInterface
     */
    public function getRecipient(): RecipientInterface;

    /**
     * @return CargoUnitInterface[]
     */
    public function getUnits(): array;
}
