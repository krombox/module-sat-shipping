<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Test\Unit\Model\Api;

use Krombox\SatShipping\Exception\ApiException;
use Krombox\SatShipping\Model\Api\Client;
use Krombox\SatShipping\Model\Api\Convert\BranchRequestToQueryParams;
use Krombox\SatShipping\Model\Api\Convert\CalculateRequestToPayload;
use Krombox\SatShipping\Model\Api\Convert\CounterpartySaveRequestToPayload;
use Krombox\SatShipping\Model\Api\Convert\TownRequestToQueryParams;
use Krombox\SatShipping\Model\Api\Convert\WaybillRequestToPayload;
use Krombox\SatShipping\Model\Api\DebugLogger;
use Krombox\SatShipping\Model\Api\ResponseMapper;
use Krombox\SatShipping\Model\Config;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\Client\CurlFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ClientTest extends TestCase
{
    private Config&MockObject $config;
    private Curl&MockObject $curl;
    private ResponseMapper&MockObject $responseMapper;
    private LoggerInterface&MockObject $logger;
    private Client $client;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->curl = $this->createMock(Curl::class);
        $curlFactory = $this->createMock(CurlFactory::class);
        $curlFactory->method('create')->willReturn($this->curl);
        $this->responseMapper = $this->createMock(ResponseMapper::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->client = new Client(
            $this->config,
            $curlFactory,
            $this->responseMapper,
            $this->createMock(BranchRequestToQueryParams::class),
            $this->createMock(TownRequestToQueryParams::class),
            $this->createMock(CalculateRequestToPayload::class),
            $this->createMock(WaybillRequestToPayload::class),
            $this->createMock(CounterpartySaveRequestToPayload::class),
            new DebugLogger($this->logger)
        );
    }

    public function testSandboxUsesDevApiKeyWhenEmpty(): void
    {
        $this->config->method('getApiUrl')->willReturn('https://api.sat.ua/study/hs/api/v1.0');
        $this->config->method('getApiKey')->willReturn('');
        $this->config->method('isSandbox')->willReturn(true);

        $this->curl->expects($this->once())
            ->method('get')
            ->with('https://api.sat.ua/study/hs/api/v1.0/main/json/getRsp?apiKey=devApiKey');
        $this->curl->method('getStatus')->willReturn(200);
        $this->curl->method('getBody')->willReturn('{"success":"true","data":[]}');
        $this->responseMapper->method('mapBranches')->with([])->willReturn([]);

        $this->assertSame([], $this->client->getBranches());
    }

    public function testProductionThrowsWhenApiKeyIsEmpty(): void
    {
        $this->config->method('getApiUrl')->willReturn('https://api.sat.ua/openws/hs/api/v1.0');
        $this->config->method('getApiKey')->willReturn('');
        $this->config->method('isSandbox')->willReturn(false);

        $this->curl->expects($this->never())->method('get');
        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('SAT Shipping API key is required in production mode.');

        $this->client->getBranches();
    }

    public function testFormatsErrorCodeAndFieldsWithoutDuplicatingNote(): void
    {
        $this->config->method('getApiUrl')->willReturn('https://api.sat.ua/study/hs/api/v1.0');
        $this->config->method('getApiKey')->willReturn('secret');

        $this->curl->method('getStatus')->willReturn(200);
        $this->curl->method('getBody')->willReturn((string)json_encode([
            'success' => 'false',
            'error' => [
                'code' => 'NNG3',
                'text' => 'Помилка при зберженні накладної на вантаж',
                'note' => 'Выдача в  не осуществляется.',
                'fields' => [
                    'rspRecipient' => 'Выдача в  не осуществляется.',
                ],
            ],
        ], JSON_UNESCAPED_UNICODE));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage(
            '[NNG3] Помилка при зберженні накладної на вантаж (rspRecipient: Выдача в  не осуществляется.)'
        );

        $this->client->getBranches();
    }

    public function testFormatsErrorCodeAndNoteWhenFieldsEmpty(): void
    {
        $this->config->method('getApiUrl')->willReturn('https://api.sat.ua/study/hs/api/v1.0');
        $this->config->method('getApiKey')->willReturn('secret');

        $this->curl->method('getStatus')->willReturn(200);
        $this->curl->method('getBody')->willReturn((string)json_encode([
            'success' => 'false',
            'error' => [
                'code' => 'gT3',
                'text' => 'Branch not found',
                'note' => 'Check ref',
            ],
        ]));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('[gT3] Branch not found (Check ref)');

        $this->client->getBranches();
    }

    public function testDebugLogsDirectoryCountWithoutApiKey(): void
    {
        $this->config->method('getApiUrl')->willReturn('https://api.sat.ua/study/hs/api/v1.0');
        $this->config->method('getApiKey')->willReturn('secret-key');
        $this->config->method('isDebugEnabled')->willReturn(true);

        $this->curl->method('getStatus')->willReturn(200);
        $this->curl->method('getBody')->willReturn('{"success":"true","data":[{"ref":"1"},{"ref":"2"}]}');
        $this->responseMapper->method('mapBranches')->willReturn([]);

        $this->logger->expects($this->once())
            ->method('debug')
            ->with(
                'SAT Shipping API request',
                $this->callback(static function (array $context): bool {
                    return $context['method'] === 'GET'
                        && $context['path'] === '/main/json/getRsp'
                        && $context['status'] === 200
                        && $context['response_count'] === 2
                        && !isset($context['query']['apiKey'])
                        && !array_key_exists('response', $context);
                })
            );

        $this->client->getBranches();
    }

    public function testPrintWaybillLabelPassesConfiguredLabelSize(): void
    {
        $this->config->method('getApiUrl')->willReturn('https://api.sat.ua/study/hs/api/v1.0');
        $this->config->method('getApiKey')->willReturn('secret-key');
        $this->config->method('getLabelSize')->with(1)->willReturn('100x100');
        $this->config->method('isDebugEnabled')->with(1)->willReturn(true);

        $this->curl->expects($this->once())
            ->method('get')
            ->with(
                'https://api.sat.ua/study/hs/api/v1.0/documents/nng/json/print'
                . '?ref=waybill-ref&apiKey=secret-key&label=100x100'
            );
        $this->curl->method('getStatus')->willReturn(200);
        $this->curl->method('getBody')->willReturn('%PDF-1.4 content');

        $this->logger->expects($this->once())
            ->method('debug')
            ->with(
                'SAT Shipping API request',
                $this->callback(static function (array $context): bool {
                    return $context['method'] === 'GET'
                        && $context['path'] === '/documents/nng/json/print'
                        && $context['query'] === ['ref' => 'waybill-ref', 'label' => '100x100']
                        && $context['status'] === 200
                        && $context['response_bytes'] === 16
                        && $context['is_pdf'] === true;
                })
            );

        $this->assertSame('%PDF-1.4 content', $this->client->printWaybillLabel('waybill-ref', 1));
    }

    public function testThrowsApiExceptionOnNon200Response(): void
    {
        $this->config->method('getApiUrl')->willReturn('https://api.sat.ua/study/hs/api/v1.0');
        $this->config->method('getApiKey')->willReturn('secret-key');

        $this->curl->method('getStatus')->willReturn(503);
        $this->curl->method('getBody')->willReturn('Service Unavailable');

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('SAT Shipping API returned unexpected response (HTTP 503)');

        $this->client->getBranches();
    }

    public function testThrowsApiExceptionOnInvalidLabelPdf(): void
    {
        $this->config->method('getApiUrl')->willReturn('https://api.sat.ua/study/hs/api/v1.0');
        $this->config->method('getApiKey')->willReturn('secret-key');
        $this->config->method('getLabelSize')->willReturn('100x100');

        $this->curl->method('getStatus')->willReturn(200);
        $this->curl->method('getBody')->willReturn('{"success":"false"}');

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('SAT Shipping API returned invalid label PDF (HTTP 200)');

        $this->client->printWaybillLabel('waybill-ref');
    }

    public function testDebugLogsMaskSensitivePiiFields(): void
    {
        $this->config->method('getApiUrl')->willReturn('https://api.sat.ua/study/hs/api/v1.0');
        $this->config->method('getApiKey')->willReturn('secret-key');
        $this->config->method('isDebugEnabled')->willReturn(true);

        $request = $this->createMock(\Krombox\SatShipping\Api\Data\Request\CounterpartyListRequestInterface::class);
        $request->method('getSearchString')->willReturn('Ivan Petrenko (+380501234567)');

        $this->curl->method('getStatus')->willReturn(200);
        $this->curl->method('getBody')->willReturn((string)json_encode([
            'success' => 'true',
            'data' => [
                [
                    'ref' => 'cp-1',
                    'description' => 'Ivan Petrenko (+380501234567)',
                    'phone' => '+380501234567',
                    'address' => 'Khreshchatyk 1',
                ],
            ],
        ]));
        $this->responseMapper->method('mapCounterparties')->willReturn([]);

        $this->logger->expects($this->once())
            ->method('debug')
            ->with(
                'SAT Shipping API request',
                $this->callback(static function (array $context): bool {
                    $row = $context['response']['data'][0] ?? [];

                    return ($context['query']['searchString'] ?? null) === '***'
                        && ($row['ref'] ?? null) === 'cp-1'
                        && ($row['description'] ?? null) === '***'
                        && ($row['phone'] ?? null) === '***'
                        && ($row['address'] ?? null) === '***';
                })
            );

        $this->client->getCounterparties($request);
    }

    public function testWrapsCurlExceptionsIntoApiExceptionWithoutChaining(): void
    {
        $this->config->method('getApiUrl')->willReturn('https://api.sat.ua/study/hs/api/v1.0');
        $this->config->method('getApiKey')->willReturn('secret-key');

        $this->curl->method('get')->willThrowException(new \Exception('Connection timed out'));

        try {
            $this->client->getBranches();
            $this->fail('Expected ApiException to be thrown.');
        } catch (ApiException $e) {
            $this->assertSame('SAT Shipping API request failed: Connection timed out', $e->getMessage());
            $this->assertNull($e->getPrevious());
        }
    }
}
