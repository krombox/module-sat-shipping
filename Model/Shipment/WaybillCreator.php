<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Shipment;

use Krombox\SatShipping\Api\ClientInterface;
use Krombox\SatShipping\Model\Label\LabelProvider;
use Krombox\SatShipping\Model\Quote\Address\CustomAttributeList;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Shipping\Model\Shipment\Request;
use Psr\Log\LoggerInterface;

class WaybillCreator
{
    /**
     * @param ClientInterface $client
     * @param WaybillRequestBuilder $requestBuilder
     * @param LabelProvider $labelProvider
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ClientInterface $client,
        private readonly WaybillRequestBuilder $requestBuilder,
        private readonly LabelProvider $labelProvider,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param Request $request
     * @return DataObject
     */
    public function create(Request $request): DataObject
    {
        $result = new DataObject();
        $order = null;
        $shippingAddress = null;

        try {
            $shipment = $request->getOrderShipment();
            $order = $shipment?->getOrder();
            $storeId = $request->getStoreId() !== null ? (int)$request->getStoreId() : null;
            $shippingAddress = $order?->getShippingAddress();

            if ($order === null || $shippingAddress === null) {
                throw new LocalizedException(__('Order shipping address is missing.'));
            }

            $waybillRequest = $this->requestBuilder->build($request, $order, $shippingAddress, $storeId);
            $waybill = $this->client->createWaybill($waybillRequest, $storeId);

            $trackingNumber = $waybill->getNumber();
            $waybillRef = $waybill->getRef();

            if ($trackingNumber === '') {
                throw new LocalizedException(__('SAT API did not return a tracking number.'));
            }

            $labelContent = $this->labelProvider->get($waybillRef, $storeId);

            $result->setTrackingNumber($trackingNumber);
            $result->setShippingLabelContent($labelContent);
        } catch (\Throwable $e) {
            $this->logger->error('SAT Shipping waybill creation failed: ' . $e->getMessage(), [
                'order_increment_id' => $order?->getIncrementId(),
                'shipping_method' => $order?->getShippingMethod(),
                'package_id' => $request->getPackageId(),
                'city_ref' => $shippingAddress?->getData(CustomAttributeList::ATTRIBUTE_SATSHIPPING_CITY_REF),
                'branch_ref' => $shippingAddress?->getData(CustomAttributeList::ATTRIBUTE_SATSHIPPING_BRANCH_REF),
            ]);
            $result->setErrors([$e->getMessage()]);
        }

        return $result;
    }
}
