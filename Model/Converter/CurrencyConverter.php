<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Converter;

use Magento\Directory\Model\CurrencyFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

class CurrencyConverter
{
    private const SAT_CURRENCY = 'UAH';

    /**
     * @var array<string, float>
     */
    private array $rates = [];

    /**
     * @param StoreManagerInterface $storeManager
     * @param CurrencyFactory $currencyFactory
     * @param PriceCurrencyInterface $priceCurrency
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly CurrencyFactory $currencyFactory,
        private readonly PriceCurrencyInterface $priceCurrency,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param float $amount
     * @param int|null $storeId
     * @param string|null $fromCurrencyCode
     * @return float
     * @throws LocalizedException
     */
    public function toUah(float $amount, ?int $storeId = null, ?string $fromCurrencyCode = null): float
    {
        return (float)$this->priceCurrency->round($amount * $this->getRateToUah($storeId, $fromCurrencyCode));
    }

    /**
     * @param float $amount
     * @param int|null $storeId
     * @return float
     * @throws LocalizedException
     */
    public function fromUah(float $amount, ?int $storeId = null): float
    {
        return (float)$this->priceCurrency->round($amount / $this->getRateToUah($storeId));
    }

    /**
     * @param int|null $storeId
     * @param string|null $fromCurrencyCode
     * @return float
     * @throws LocalizedException
     */
    private function getRateToUah(?int $storeId, ?string $fromCurrencyCode = null): float
    {
        $currencyCode = $fromCurrencyCode !== null && $fromCurrencyCode !== ''
            ? $fromCurrencyCode
            : (string)$this->storeManager->getStore($storeId)->getBaseCurrencyCode();
        if ($currencyCode === self::SAT_CURRENCY) {
            return 1.0;
        }

        if (isset($this->rates[$currencyCode])) {
            return $this->rates[$currencyCode];
        }

        $rate = $this->currencyFactory->create()
            ->load($currencyCode)
            ->getAnyRate(self::SAT_CURRENCY);

        if (!is_numeric($rate) || (float)$rate <= 0) {
            $message = __(
                'Can\'t convert currency between "%1" and "%2" for SAT Shipping.',
                $currencyCode,
                self::SAT_CURRENCY
            );
            $this->logger->critical($message);

            throw new LocalizedException($message);
        }

        return $this->rates[$currencyCode] = (float)$rate;
    }
}
