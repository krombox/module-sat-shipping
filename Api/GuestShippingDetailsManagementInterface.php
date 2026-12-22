<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Api;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;

interface GuestShippingDetailsManagementInterface
{
    /**
     * @param string $cartId
     * @param \Krombox\SatShipping\Api\Data\ShippingDetailsInterface $details
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function save(string $cartId, ShippingDetailsInterface $details): bool;
}
