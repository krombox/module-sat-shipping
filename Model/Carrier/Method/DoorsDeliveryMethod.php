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

class DoorsDeliveryMethod implements DeliveryMethodInterface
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
        return SatShipping::METHOD_DOORS;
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

        return $cityRef !== null && $cityRef !== '' && $this->cityResolver->hasDoorDelivery($cityRef);
    }

    /**
     * @inheritdoc
     */
    public function resolveRecipient(ShippingDetailsInterface $details): RecipientInterface
    {
        return $this->recipientFactory->create([
            'deliveryToDoors' => true,
            'cityRef' => $details->getCityRef(),
            'address' => $this->resolveDoorAddress($details),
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
        $cityRef = $details?->getCityRef();
        if ($details === null || $cityRef === null || $cityRef === '') {
            throw new LocalizedException(__('SAT recipient city ref is missing on the order address.'));
        }

        $doorAddress = $this->resolveDoorAddress($details);
        if ($doorAddress === null) {
            throw new LocalizedException(__('SAT recipient door address is missing on the order address.'));
        }

        return $this->recipientFactory->create([
            'deliveryToDoors' => true,
            'cityRef' => $cityRef,
            'address' => $doorAddress,
            'ref' => $ref,
            'phone' => $phone,
            'contactName' => $contactName,
        ]);
    }

    /**
     * @param ShippingDetailsInterface $details
     * @return string|null
     */
    private function resolveDoorAddress(ShippingDetailsInterface $details): ?string
    {
        $doorAddress = $details->getDoorAddress();

        return $doorAddress !== null && $doorAddress !== '' ? $doorAddress : null;
    }
}
