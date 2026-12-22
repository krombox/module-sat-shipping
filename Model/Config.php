<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model;

use Krombox\SatShipping\Model\Config\Source\ApiMode;
use Krombox\SatShipping\Model\Config\Source\LabelSize;
use Krombox\SatShipping\Model\Config\Source\SendFrom;
use Krombox\SatShipping\Model\Data\DimensionAttributes;
use Krombox\SatShipping\Model\Data\DimensionAttributesFactory;
use Krombox\SatShipping\Model\Data\Dimensions;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;

class Config extends AbstractConfig
{
    public const CONFIG_XML_PATH = 'carriers/satshipping';

    public const ACTIVE = 'active';
    public const API_MODE = 'api_mode';
    public const API_KEY = 'api_key';
    public const CARGO_TYPE = 'cargo_type';
    public const CARGO_DESCRIPTION = 'cargo_description';
    public const DEFAULT_WEIGHT = 'default_weight';
    public const DIMENSION_LENGTH_ATTRIBUTE = 'dimension_length_attribute';
    public const DIMENSION_WIDTH_ATTRIBUTE = 'dimension_width_attribute';
    public const DIMENSION_HEIGHT_ATTRIBUTE = 'dimension_height_attribute';
    public const PAYER_TYPE = 'payer_type';
    public const PAYMENT_METHOD = 'payment_method';
    public const LABEL_SIZE = 'label_size';
    public const SYNC_ENABLED = 'sync_enabled';
    public const DEBUG = 'debug';

    public const SENDER_SEND_FROM = 'sender_send_from';
    public const SENDER_CITY = 'sender_city';
    public const SENDER_BRANCH = 'sender_branch';
    public const SENDER_ADDRESS = 'sender_address';

    private const SANDBOX_API_URL = 'https://api.sat.ua/study/hs/api/v1.0';
    private const PRODUCTION_API_URL = 'https://api.sat.ua/openws/hs/api/v1.0';
    private const DEFAULT_CARGO_TYPE = CargoType::PARCEL->value;
    private const FALLBACK_WEIGHT_KG = 1.0;

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param EncryptorInterface $encryptor
     * @param DimensionAttributesFactory $dimensionAttributesFactory
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        EncryptorInterface $encryptor,
        private readonly DimensionAttributesFactory $dimensionAttributesFactory
    ) {
        parent::__construct($scopeConfig, $encryptor);
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::ACTIVE, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function isDebugEnabled(?int $storeId = null): bool
    {
        return $this->isSetFlag(self::DEBUG, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getApiMode(?int $storeId = null): string
    {
        $mode = (string)$this->getValue(self::API_MODE, $storeId);

        return $mode === ApiMode::PRODUCTION ? ApiMode::PRODUCTION : ApiMode::SANDBOX;
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function isSandbox(?int $storeId = null): bool
    {
        return $this->getApiMode($storeId) === ApiMode::SANDBOX;
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getApiUrl(?int $storeId = null): string
    {
        return $this->isSandbox($storeId) ? self::SANDBOX_API_URL : self::PRODUCTION_API_URL;
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getApiKey(?int $storeId = null): string
    {
        return $this->getEncryptedValue(self::API_KEY, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCargoType(?int $storeId = null): string
    {
        $cargoType = (string)$this->getValue(self::CARGO_TYPE, $storeId);

        return $cargoType !== '' ? $cargoType : self::DEFAULT_CARGO_TYPE;
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getCargoDescription(?int $storeId = null): string
    {
        return (string)$this->getValue(self::CARGO_DESCRIPTION, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return float
     */
    public function getDefaultWeight(?int $storeId = null): float
    {
        $weight = (float)$this->getValue(self::DEFAULT_WEIGHT, $storeId);

        return $weight > 0 ? $weight : self::FALLBACK_WEIGHT_KG;
    }

    /**
     * @return DimensionAttributes|null
     */
    public function getDimensionAttributes(): ?DimensionAttributes
    {
        $length = trim((string)$this->getDefaultScopeValue(self::DIMENSION_LENGTH_ATTRIBUTE));
        $width = trim((string)$this->getDefaultScopeValue(self::DIMENSION_WIDTH_ATTRIBUTE));
        $height = trim((string)$this->getDefaultScopeValue(self::DIMENSION_HEIGHT_ATTRIBUTE));

        if ($length === '' || $width === '' || $height === '') {
            return null;
        }

        return $this->dimensionAttributesFactory->create([
            Dimensions::LENGTH => $length,
            Dimensions::WIDTH => $width,
            Dimensions::HEIGHT => $height,
        ]);
    }

    /**
     * @return bool
     */
    public function hasAllDimensionAttributes(): bool
    {
        return $this->getDimensionAttributes() !== null;
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getPaymentMethod(?int $storeId = null): string
    {
        return (string)$this->getValue(self::PAYMENT_METHOD, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getLabelSize(?int $storeId = null): string
    {
        $labelSize = (string)$this->getValue(self::LABEL_SIZE, $storeId);

        return $labelSize !== '' ? $labelSize : LabelSize::SIZE_100X100;
    }

    /**
     * @return bool
     */
    public function isSyncEnabled(): bool
    {
        return $this->isSetFlag(self::SYNC_ENABLED);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getSenderSendFrom(?int $storeId = null): string
    {
        $sendFrom = (string)$this->getValue(self::SENDER_SEND_FROM, $storeId);

        return $sendFrom !== '' ? $sendFrom : SendFrom::BRANCH;
    }

    /**
     * @param int|null $storeId
     * @return bool
     */
    public function isSenderFromDoors(?int $storeId = null): bool
    {
        return $this->getSenderSendFrom($storeId) === SendFrom::DOORS;
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getSenderCity(?int $storeId = null): string
    {
        return (string)$this->getValue(self::SENDER_CITY, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getSenderBranch(?int $storeId = null): string
    {
        return (string)$this->getValue(self::SENDER_BRANCH, $storeId);
    }

    /**
     * @param int|null $storeId
     * @return string
     */
    public function getSenderAddress(?int $storeId = null): string
    {
        return (string)$this->getValue(self::SENDER_ADDRESS, $storeId);
    }

    /**
     * @inheritdoc
     */
    public function getXmlPath(): string
    {
        return self::CONFIG_XML_PATH;
    }

    /**
     * @param int|null $storeId
     * @return PayerType
     */
    public function getPayerType(?int $storeId = null): PayerType
    {
        $value = (string)$this->getValue(self::PAYER_TYPE, $storeId);

        return PayerType::tryFrom($value) ?? PayerType::SENDER;
    }
}
