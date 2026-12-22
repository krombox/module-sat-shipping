<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model;

use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Api\GuestShippingDetailsManagementInterface;
use Krombox\SatShipping\Api\ShippingDetailsManagementInterface;
use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;

class GuestShippingDetailsManagement implements GuestShippingDetailsManagementInterface
{
    /**
     * @param MaskedQuoteIdToQuoteIdInterface $maskedQuoteIdToQuoteId
     * @param ShippingDetailsManagementInterface $shippingDetailsManagement
     */
    public function __construct(
        private readonly MaskedQuoteIdToQuoteIdInterface $maskedQuoteIdToQuoteId,
        private readonly ShippingDetailsManagementInterface $shippingDetailsManagement
    ) {
    }

    /**
     * @inheritdoc
     */
    public function save(string $cartId, ShippingDetailsInterface $details): bool
    {
        $quoteId = $this->maskedQuoteIdToQuoteId->execute($cartId);

        return $this->shippingDetailsManagement->save($quoteId, $details);
    }
}
