<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Carrier\Method;

use Krombox\SatShipping\Api\Data\Request\RecipientInterface;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Model\Config\MethodConfig;
use Magento\Framework\Exception\LocalizedException;

interface DeliveryMethodInterface
{
    /**
     * @return string
     */
    public function getCode(): string;

    /**
     * @return MethodConfig
     */
    public function getConfig(): MethodConfig;

    /**
     * @param ShippingDetailsInterface $details
     * @return bool
     */
    public function hasRecipient(ShippingDetailsInterface $details): bool;

    /**
     * @param ShippingDetailsInterface $details
     * @return RecipientInterface
     */
    public function resolveRecipient(ShippingDetailsInterface $details): RecipientInterface;

    /**
     * @param ShippingDetailsInterface|null $details
     * @param string|null $ref
     * @param string|null $phone
     * @param string|null $contactName
     * @return RecipientInterface
     * @throws LocalizedException
     */
    public function resolveWaybillRecipient(
        ?ShippingDetailsInterface $details,
        ?string $ref = null,
        ?string $phone = null,
        ?string $contactName = null
    ): RecipientInterface;
}
