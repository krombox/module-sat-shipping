<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Rate;

use Krombox\SatShipping\Api\Data\Request\CalculateRequestInterface;
use Krombox\SatShipping\Model\Api\Convert\CalculateRequestToPayload;
use Krombox\SatShipping\Model\Config;
use Krombox\SatShipping\Model\Rate\RateCache;
use Magento\Framework\App\CacheInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RateCacheTest extends TestCase
{
    private Config&MockObject $config;
    private CalculateRequestToPayload&MockObject $calculateRequestToPayload;
    private CacheInterface&MockObject $cache;
    private RateCache $rateCache;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->config->method('getApiMode')->willReturn('sandbox');
        $this->calculateRequestToPayload = $this->createMock(CalculateRequestToPayload::class);
        $this->calculateRequestToPayload->method('execute')->willReturn(['townRecipient' => 'city-1']);
        $this->cache = $this->createMock(CacheInterface::class);

        $this->rateCache = new RateCache(
            $this->config,
            $this->calculateRequestToPayload,
            $this->cache
        );
    }

    public function testLoadReturnsNullOnMiss(): void
    {
        $request = $this->createMock(CalculateRequestInterface::class);
        $this->cache->expects($this->once())->method('load')->willReturn(false);

        $this->assertNull($this->rateCache->load($request, 1));
    }

    public function testLoadMemoizesCacheHitAcrossCalls(): void
    {
        $request = $this->createMock(CalculateRequestInterface::class);
        $this->cache->expects($this->once())->method('load')->willReturn('145.5');

        $this->assertSame(145.5, $this->rateCache->load($request, 1));
        $this->assertSame(145.5, $this->rateCache->load($request, 1));
    }

    public function testSavePersistsToCacheAndMemoizes(): void
    {
        $request = $this->createMock(CalculateRequestInterface::class);
        $this->cache->expects($this->once())
            ->method('save')
            ->with('107', $this->stringStartsWith('krombox_satshipping_rate_'), ['KROMBOX_SATSHIPPING_RATE'], 900);
        $this->cache->expects($this->never())->method('load');

        $this->rateCache->save($request, 107.0, 1);

        $this->assertSame(107.0, $this->rateCache->load($request, 1));
    }
}
