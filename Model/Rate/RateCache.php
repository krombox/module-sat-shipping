<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Rate;

use Krombox\SatShipping\Api\Data\Request\CalculateRequestInterface;
use Krombox\SatShipping\Model\Api\Convert\CalculateRequestToPayload;
use Krombox\SatShipping\Model\Config;
use Magento\Framework\App\CacheInterface;

class RateCache
{
    private const CACHE_PREFIX = 'krombox_satshipping_rate_';
    private const CACHE_TAG = 'KROMBOX_SATSHIPPING_RATE';
    private const CACHE_LIFETIME = 900;

    /**
     * @var array<string, float>
     */
    private array $memoizedCosts = [];

    /**
     * @param Config $config
     * @param CalculateRequestToPayload $calculateRequestToPayload
     * @param CacheInterface $cache
     */
    public function __construct(
        private readonly Config $config,
        private readonly CalculateRequestToPayload $calculateRequestToPayload,
        private readonly CacheInterface $cache
    ) {
    }

    /**
     * @param CalculateRequestInterface $request
     * @param int|null $storeId
     * @return float|null
     */
    public function load(CalculateRequestInterface $request, ?int $storeId = null): ?float
    {
        $cacheKey = $this->buildCacheKey($request, $storeId);
        if (isset($this->memoizedCosts[$cacheKey])) {
            return $this->memoizedCosts[$cacheKey];
        }

        $cached = $this->cache->load($cacheKey);
        if (is_string($cached) && is_numeric($cached)) {
            return $this->memoizedCosts[$cacheKey] = (float)$cached;
        }

        return null;
    }

    /**
     * @param CalculateRequestInterface $request
     * @param float $cost
     * @param int|null $storeId
     * @return void
     */
    public function save(CalculateRequestInterface $request, float $cost, ?int $storeId = null): void
    {
        $cacheKey = $this->buildCacheKey($request, $storeId);
        $this->memoizedCosts[$cacheKey] = $cost;
        $this->cache->save((string)$cost, $cacheKey, [self::CACHE_TAG], self::CACHE_LIFETIME);
    }

    /**
     * @param CalculateRequestInterface $request
     * @param int|null $storeId
     * @return string
     */
    private function buildCacheKey(CalculateRequestInterface $request, ?int $storeId): string
    {
        $payload = [
            'mode' => $this->config->getApiMode($storeId),
            'request' => $this->calculateRequestToPayload->execute($request),
        ];

        return self::CACHE_PREFIX . hash('sha256', (string)json_encode($payload));
    }
}
