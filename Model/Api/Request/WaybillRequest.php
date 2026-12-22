<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api\Request;

use Krombox\SatShipping\Api\Data\Request\CargoUnitInterface;
use Krombox\SatShipping\Api\Data\Request\RecipientInterface;
use Krombox\SatShipping\Api\Data\Request\SenderInterface;
use Krombox\SatShipping\Api\Data\Request\WaybillRequestInterface;

class WaybillRequest extends CalculateRequest implements WaybillRequestInterface
{
    /**
     * @param SenderInterface $sender
     * @param RecipientInterface $recipient
     * @param CargoUnitInterface[] $units
     * @param string $externalId
     * @param string $payerType
     * @param string $paymentMethod
     */
    public function __construct(
        SenderInterface $sender,
        RecipientInterface $recipient,
        array $units,
        private readonly string $externalId,
        private readonly string $payerType,
        private readonly string $paymentMethod
    ) {
        parent::__construct($sender, $recipient, $units);
    }

    /**
     * @inheritdoc
     */
    public function getExternalId(): string
    {
        return $this->externalId;
    }

    /**
     * @inheritdoc
     */
    public function getPayerType(): string
    {
        return $this->payerType;
    }

    /**
     * @inheritdoc
     */
    public function getPaymentMethod(): string
    {
        return $this->paymentMethod;
    }
}
