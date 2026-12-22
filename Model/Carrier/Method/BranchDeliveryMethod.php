<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Carrier\Method;

use Krombox\SatShipping\Api\Data\Request\RecipientInterface;
use Krombox\SatShipping\Api\Data\Request\RecipientInterfaceFactory;
use Krombox\SatShipping\Api\Data\ShippingDetailsInterface;
use Krombox\SatShipping\Model\Carrier\SatShipping;
use Krombox\SatShipping\Model\Config\MethodConfig;
use Krombox\SatShipping\Service\CityResolver;
use Magento\Framework\Exception\LocalizedException;

class BranchDeliveryMethod implements DeliveryMethodInterface
{
    /**
     * @param MethodConfig $config
     * @param RecipientInterfaceFactory $recipientFactory
     * @param CityResolver $cityResolver
     */
    public function __construct(
        private readonly MethodConfig $config,
        private readonly RecipientInterfaceFactory $recipientFactory,
        private readonly CityResolver $cityResolver
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getCode(): string
    {
        return SatShipping::METHOD_BRANCH;
    }

    /**
     * @inheritdoc
     */
    public function getConfig(): MethodConfig
    {
        return $this->config;
    }

    /**
     * @inheritdoc
     */
    public function hasRecipient(ShippingDetailsInterface $details): bool
    {
        $cityRef = $details->getCityRef();

        return $cityRef !== null && $cityRef !== '' && $this->cityResolver->hasBranch($cityRef);
    }

    /**
     * @inheritdoc
     */
    public function resolveRecipient(ShippingDetailsInterface $details): RecipientInterface
    {
        return $this->recipientFactory->create([
            'deliveryToDoors' => false,
            'cityRef' => $details->getCityRef(),
        ]);
    }

    /**
     * @inheritdoc
     */
    public function resolveWaybillRecipient(
        ?ShippingDetailsInterface $details,
        ?string $ref = null,
        ?string $phone = null,
        ?string $contactName = null
    ): RecipientInterface {
        $branchRef = $details?->getBranchRef();
        if ($branchRef === null || $branchRef === '') {
            throw new LocalizedException(__('SAT recipient branch ref is missing on the order address.'));
        }

        return $this->recipientFactory->create([
            'deliveryToDoors' => false,
            'branchRef' => $branchRef,
            'ref' => $ref,
            'phone' => $phone,
            'contactName' => $contactName,
        ]);
    }
}
