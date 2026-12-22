<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Checkout\Handler;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Model\Checkout\ShippingInformationData;
use Magento\Framework\Exception\LocalizedException;

interface MethodHandlerInterface
{
    /**
     * @param ShippingInformationData $data
     * @return ShippingDetailsInterface
     * @throws LocalizedException
     */
    public function handle(ShippingInformationData $data): ShippingDetailsInterface;
}
