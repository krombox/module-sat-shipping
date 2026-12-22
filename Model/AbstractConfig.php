<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;

abstract class AbstractConfig
{
    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        protected readonly ScopeConfigInterface $scopeConfig,
        protected readonly EncryptorInterface $encryptor
    ) {
    }

    /**
     * @param string $field
     * @param int|string|null $storeId
     * @return mixed
     */
    public function getValue(string $field, int|string|null $storeId = null): mixed
    {
        return $this->scopeConfig->getValue(
            $this->getXmlPath() . '/' . $field,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @param string $field
     * @return mixed
     */
    public function getDefaultScopeValue(string $field): mixed
    {
        return $this->scopeConfig->getValue(
            $this->getXmlPath() . '/' . $field,
            ScopeConfigInterface::SCOPE_TYPE_DEFAULT
        );
    }

    /**
     * @param string $field
     * @param int|string|null $storeId
     * @return string
     */
    public function getEncryptedValue(string $field, int|string|null $storeId = null): string
    {
        $value = (string)$this->getValue($field, $storeId);

        return $value !== '' ? $this->encryptor->decrypt($value) : '';
    }

    /**
     * @param string $field
     * @param int|string|null $storeId
     * @return bool
     */
    public function isSetFlag(string $field, int|string|null $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            $this->getXmlPath() . '/' . $field,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @return string
     */
    abstract public function getXmlPath(): string;
}
