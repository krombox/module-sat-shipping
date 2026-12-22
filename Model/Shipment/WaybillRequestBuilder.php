<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Shipment;

use Krombox\SatShipping\Api\Data\Request\WaybillRequestInterface;
use Krombox\SatShipping\Api\Data\Request\WaybillRequestInterfaceFactory;
use Krombox\SatShipping\Model\CargoType;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodPool;
use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\PayerType;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Krombox\SatShipping\Model\Rate\SenderResolver;
use Krombox\SatShipping\Model\Resolver\PayerTypeResolver;
use Krombox\SatShipping\Model\Resolver\ShippingDetailsResolver;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Address as OrderAddress;
use Magento\Shipping\Model\Shipment\Request;

class WaybillRequestBuilder
{
    /**
     * @param Config $config
     * @param DeliveryMethodPool $methodPool
     * @param SenderResolver $senderResolver
     * @param ShippingDetailsResolver $shippingDetailsResolver
     * @param CounterpartyResolver $counterpartyResolver
     * @param PayerTypeResolver $payerTypeResolver
     * @param WaybillRequestInterfaceFactory $waybillRequestFactory
     * @param WaybillUnitResolver $waybillUnitResolver
     */
    public function __construct(
        private readonly Config $config,
        private readonly DeliveryMethodPool $methodPool,
        private readonly SenderResolver $senderResolver,
        private readonly ShippingDetailsResolver $shippingDetailsResolver,
        private readonly CounterpartyResolver $counterpartyResolver,
        private readonly PayerTypeResolver $payerTypeResolver,
        private readonly WaybillRequestInterfaceFactory $waybillRequestFactory,
        private readonly WaybillUnitResolver $waybillUnitResolver
    ) {
    }

    /**
     * @param Request $request
     * @param Order $order
     * @param OrderAddress $shippingAddress
     * @param int|null $storeId
     * @return WaybillRequestInterface
     * @throws LocalizedException
     */
    public function build(
        Request $request,
        Order $order,
        OrderAddress $shippingAddress,
        ?int $storeId
    ): WaybillRequestInterface {
        $packagingType = (string)$request->getPackagingType();
        $cargoType = CargoType::tryFrom($packagingType)?->value
            ?? $this->config->getCargoType($storeId);
        $units = $this->waybillUnitResolver->resolve($request, $order, $cargoType, $storeId);

        $method = $this->methodPool->get((string)$request->getShippingMethod());
        $details = $this->shippingDetailsResolver->resolveFromAddress($shippingAddress);
        $sender = $this->senderResolver->resolveForWaybill($storeId);
        $recipientName = trim((string)$request->getRecipientContactPersonName())
            ?: trim(sprintf('%s %s', (string)$shippingAddress->getFirstname(), (string)$shippingAddress->getLastname()));
        $recipientPhone = trim((string)$request->getRecipientContactPhoneNumber())
            ?: trim((string)$shippingAddress->getTelephone());

        // Validate recipient locally before calling SAT counterparty API
        $method->resolveWaybillRecipient($details);

        $counterpartyRef = $this->counterpartyResolver->resolve(
            $recipientName,
            $recipientPhone,
            (string)$details?->getCityRef(),
            $details?->getDoorAddress(),
            $storeId
        );

        return $this->waybillRequestFactory->create([
            'sender' => $sender,
            'recipient' => $method->resolveWaybillRecipient($details, $counterpartyRef, $recipientPhone, $recipientName),
            'units' => $units,
            'externalId' => sprintf('%s-%s', (string)$order->getIncrementId(), (string)$request->getPackageId()),
            // Prefer payer type snapshotted at checkout; fall back to current config for older orders
            'payerType' => (
                PayerType::tryFrom((string)$shippingAddress->getData(CustomAttributeList::ATTRIBUTE_SATSHIPPING_PAYER_TYPE))
                ?? $this->payerTypeResolver->resolve(
                    $method,
                    max(0.0, (float)$order->getBaseSubtotal() + (float)$order->getBaseDiscountAmount()),
                    $storeId
                )
            )->value,
            'paymentMethod' => $this->config->getPaymentMethod($storeId),
        ]);
    }
}
