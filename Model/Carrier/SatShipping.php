<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Carrier;

use Krombox\SatShipping\Model\CargoType;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodInterface;
use Krombox\SatShipping\Model\Carrier\Method\DeliveryMethodPool;
use Krombox\SatShipping\Model\PayerType;
use Krombox\SatShipping\Model\Rate\RateContext;
use Krombox\SatShipping\Model\Rate\RateContextFactory;
use Krombox\SatShipping\Model\Rate\RatePriceResolver;
use Krombox\SatShipping\Model\Resolver\PayerTypeResolver;
use Krombox\SatShipping\Model\Shipment\WaybillCreator;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Directory\Helper\Data as DirectoryHelper;
use Magento\Directory\Model\CountryFactory;
use Magento\Directory\Model\CurrencyFactory;
use Magento\Directory\Model\RegionFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Xml\Security;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Address\RateResult\ErrorFactory;
use Magento\Quote\Model\Quote\Address\RateResult\Method;
use Magento\Quote\Model\Quote\Address\RateResult\MethodFactory;
use Magento\Shipping\Model\Carrier\AbstractCarrierOnline;
use Magento\Shipping\Model\Carrier\CarrierInterface;
use Magento\Shipping\Model\Rate\Result;
use Magento\Shipping\Model\Rate\ResultFactory;
use Magento\Shipping\Model\Shipment\Request as ShipmentRequest;
use Magento\Shipping\Model\Simplexml\ElementFactory;
use Magento\Shipping\Model\Tracking\Result as TrackingResult;
use Magento\Shipping\Model\Tracking\Result\ErrorFactory as TrackErrorFactory;
use Magento\Shipping\Model\Tracking\Result\StatusFactory as TrackStatusFactory;
use Magento\Shipping\Model\Tracking\ResultFactory as TrackResultFactory;
use Psr\Log\LoggerInterface;

class SatShipping extends AbstractCarrierOnline implements CarrierInterface
{
    public const CARRIER_CODE = 'satshipping';
    public const METHOD_BRANCH = 'branch';
    public const METHOD_DOORS = 'doors';
    private const TRACKING_URL_TEMPLATE = 'https://www.sat.ua/treking/tracking/?number=%s';

    /**
     * @var string
     */
    protected $_code = self::CARRIER_CODE;

    /**
     * @var bool
     */
    protected $_isFixed = false;

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param ErrorFactory $rateErrorFactory
     * @param LoggerInterface $logger
     * @param Security $xmlSecurity
     * @param ElementFactory $xmlElFactory
     * @param ResultFactory $rateFactory
     * @param MethodFactory $rateMethodFactory
     * @param TrackResultFactory $trackFactory
     * @param TrackErrorFactory $trackErrorFactory
     * @param TrackStatusFactory $trackStatusFactory
     * @param RegionFactory $regionFactory
     * @param CountryFactory $countryFactory
     * @param CurrencyFactory $currencyFactory
     * @param DirectoryHelper $directoryData
     * @param StockRegistryInterface $stockRegistry
     * @param DeliveryMethodPool $methodPool
     * @param RateContextFactory $rateContextFactory
     * @param RatePriceResolver $ratePriceResolver
     * @param PayerTypeResolver $payerTypeResolver
     * @param WaybillCreator $waybillCreator
     * @param array $data
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        ErrorFactory $rateErrorFactory,
        LoggerInterface $logger,
        Security $xmlSecurity,
        ElementFactory $xmlElFactory,
        ResultFactory $rateFactory,
        MethodFactory $rateMethodFactory,
        TrackResultFactory $trackFactory,
        TrackErrorFactory $trackErrorFactory,
        TrackStatusFactory $trackStatusFactory,
        RegionFactory $regionFactory,
        CountryFactory $countryFactory,
        CurrencyFactory $currencyFactory,
        DirectoryHelper $directoryData,
        StockRegistryInterface $stockRegistry,
        private readonly DeliveryMethodPool $methodPool,
        private readonly RateContextFactory $rateContextFactory,
        private readonly RatePriceResolver $ratePriceResolver,
        private readonly PayerTypeResolver $payerTypeResolver,
        private readonly WaybillCreator $waybillCreator,
        array $data = []
    ) {
        parent::__construct(
            $scopeConfig,
            $rateErrorFactory,
            $logger,
            $xmlSecurity,
            $xmlElFactory,
            $rateFactory,
            $rateMethodFactory,
            $trackFactory,
            $trackErrorFactory,
            $trackStatusFactory,
            $regionFactory,
            $countryFactory,
            $currencyFactory,
            $directoryData,
            $stockRegistry,
            $data
        );
    }

    /**
     * Collect and get rates
     *
     * @param RateRequest $request
     * @return Result|bool
     */
    public function collectRates(RateRequest $request)
    {
        if (!$this->getConfigFlag('active')) {
            return false;
        }

        $context = $this->rateContextFactory->create($request);
        $methods = $this->methodPool->getEnabled($context->storeId);

        if ($methods === []) {
            return false;
        }

        $details = $context->shippingDetails;
        $cityRef = $details?->getCityRef();
        $hasCity = $details !== null && $cityRef !== null && $cityRef !== '';

        /** @var Result $result */
        $result = $this->_rateFactory->create();

        foreach ($methods as $method) {
            if ($hasCity && !$method->hasRecipient($details)) {
                continue;
            }

            $rateMethod = $this->createRateMethod($method, $context);
            if ($rateMethod !== null) {
                $result->append($rateMethod);
            }
        }

        return $result->getAllRates() === [] ? false : $result;
    }

    /**
     * Get allowed shipping methods
     *
     * @return array
     */
    public function getAllowedMethods()
    {
        $methods = [];

        foreach ($this->methodPool->getEnabled() as $method) {
            $methods[$method->getCode()] = $method->getConfig()->getTitle();
        }

        return $methods;
    }

    /**
     * @param DeliveryMethodInterface $method
     * @param RateContext $context
     * @return Method|null
     */
    private function createRateMethod(DeliveryMethodInterface $method, RateContext $context): ?Method
    {
        $title = $method->getConfig()->getTitle($context->storeId);
        $isRecipientPayer = $this->payerTypeResolver->resolve(
            $method,
            $context->packageValueWithDiscount,
            $context->storeId
        ) === PayerType::RECIPIENT;

        $price = $isRecipientPayer ? 0.0 : $this->ratePriceResolver->resolve($method, $context);
        if ($price === null) {
            return null;
        }

        if ($isRecipientPayer) {
            $title = (string)__('%1 (delivery paid on receipt)', $title);
        }

        /** @var Method $rateMethod */
        $rateMethod = $this->_rateMethodFactory->create();
        $rateMethod->setCarrier($this->_code);
        $rateMethod->setCarrierTitle($this->getConfigData('title'));
        $rateMethod->setMethod($method->getCode());
        $rateMethod->setMethodTitle($title);
        $rateMethod->setPrice($isRecipientPayer ? 0.0 : $price);
        $rateMethod->setCost($price);

        return $rateMethod;
    }

    /**
     * @param DataObject $request
     * @return $this
     */
    public function processAdditionalValidation(DataObject $request)
    {
        return $this;
    }

    /**
     * @param string|null $countryId
     * @return bool
     */
    public function isZipCodeRequired($countryId = null)
    {
        return false;
    }

    /**
     * @param DataObject|null $params
     * @return array
     */
    public function getContainerTypes(?DataObject $params = null)
    {
        return CargoType::toArray(CargoType::supportedCases());
    }

    /**
     * @return string[]
     */
    public function getCustomizableContainerTypes()
    {
        return CargoType::customizableValues();
    }

    /**
     * @param string|array $trackings
     * @return TrackingResult
     */
    public function getTracking($trackings): TrackingResult
    {
        $result = $this->_trackFactory->create();
        $numbers = is_array($trackings) ? $trackings : [$trackings];

        foreach ($numbers as $trackingNumber) {
            $status = $this->_trackStatusFactory->create();
            $status->setCarrier($this->_code);
            $status->setCarrierTitle((string)$this->getConfigData('title'));
            $status->setTracking((string)$trackingNumber);
            $status->setUrl(sprintf(self::TRACKING_URL_TEMPLATE, rawurlencode((string)$trackingNumber)));
            $result->append($status);
        }

        return $result;
    }

    /**
     * @param DataObject $request
     * @return DataObject
     */
    protected function _doShipmentRequest(DataObject $request)
    {
        $this->_prepareShipmentRequest($request);

        if (!$request instanceof ShipmentRequest) {
            return new DataObject(['errors' => [(string)__('Invalid shipment request.')]]);
        }

        return $this->waybillCreator->create($request);
    }
}
