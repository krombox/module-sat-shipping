<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Request;

use Krombox\SatShipping\Api\Data\Request\CalculateRequestInterface;
use Krombox\SatShipping\Api\Data\Request\CargoUnitInterface;
use Krombox\SatShipping\Api\Data\Request\RecipientInterface;
use Krombox\SatShipping\Api\Data\Request\SenderInterface;

class CalculateRequest implements CalculateRequestInterface
{
    /**
     * @param SenderInterface $sender
     * @param RecipientInterface $recipient
     * @param CargoUnitInterface[] $units
     */
    public function __construct(
        private readonly SenderInterface $sender,
        private readonly RecipientInterface $recipient,
        private readonly array $units
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getSender(): SenderInterface
    {
        return $this->sender;
    }

    /**
     * @inheritdoc
     */
    public function getRecipient(): RecipientInterface
    {
        return $this->recipient;
    }

    /**
     * @inheritdoc
     */
    public function getUnits(): array
    {
        return $this->units;
    }
}
