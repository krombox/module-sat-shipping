<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api\Data\Request;

interface WaybillRequestInterface extends CalculateRequestInterface
{
    /**
     * @return string
     */
    public function getExternalId(): string;

    /**
     * @return string
     */
    public function getPayerType(): string;

    /**
     * @return string
     */
    public function getPaymentMethod(): string;
}
