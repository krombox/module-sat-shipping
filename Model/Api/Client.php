<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api;

use Krombox\SatShipping\Api\ClientInterface;
use Krombox\SatShipping\Api\Data\Request\BranchRequestInterface;
use Krombox\SatShipping\Api\Data\Request\CalculateRequestInterface;
use Krombox\SatShipping\Api\Data\Request\CounterpartyListRequestInterface;
use Krombox\SatShipping\Api\Data\Request\CounterpartySaveRequestInterface;
use Krombox\SatShipping\Api\Data\Request\TownRequestInterface;
use Krombox\SatShipping\Api\Data\Request\WaybillRequestInterface;
use Krombox\SatShipping\Api\Data\Response\CalculationResponseInterface;
use Krombox\SatShipping\Api\Data\Response\CounterpartyResponseInterface;
use Krombox\SatShipping\Api\Data\Response\WaybillResponseInterface;
use Krombox\SatShipping\Exception\ApiException;
use Krombox\SatShipping\Model\Api\Convert\BranchRequestToQueryParams;
use Krombox\SatShipping\Model\Api\Convert\CalculateRequestToPayload;
use Krombox\SatShipping\Model\Api\Convert\CounterpartySaveRequestToPayload;
use Krombox\SatShipping\Model\Api\Convert\TownRequestToQueryParams;
use Krombox\SatShipping\Model\Api\Convert\WaybillRequestToPayload;
use Krombox\SatShipping\Model\Config;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\Webapi\Rest\Request as RestRequest;

class Client implements ClientInterface
{
    private const DEV_API_KEY = 'devApiKey';
    private const CONNECT_TIMEOUT = 3;

    /**
     * @param Config $config
     * @param CurlFactory $curlFactory
     * @param ResponseMapper $responseMapper
     * @param BranchRequestToQueryParams $branchRequestToQueryParams
     * @param TownRequestToQueryParams $townRequestToQueryParams
     * @param CalculateRequestToPayload $calculateRequestToPayload
     * @param WaybillRequestToPayload $waybillRequestToPayload
     * @param CounterpartySaveRequestToPayload $counterpartySaveRequestToPayload
     * @param DebugLogger $debugLogger
     * @param int $timeout
     */
    public function __construct(
        private readonly Config $config,
        private readonly CurlFactory $curlFactory,
        private readonly ResponseMapper $responseMapper,
        private readonly BranchRequestToQueryParams $branchRequestToQueryParams,
        private readonly TownRequestToQueryParams $townRequestToQueryParams,
        private readonly CalculateRequestToPayload $calculateRequestToPayload,
        private readonly WaybillRequestToPayload $waybillRequestToPayload,
        private readonly CounterpartySaveRequestToPayload $counterpartySaveRequestToPayload,
        private readonly DebugLogger $debugLogger,
        private readonly int $timeout = 10
    ) {
    }

    /**
     * @inheritdoc
     */
    public function calculate(CalculateRequestInterface $request, ?int $storeId = null): CalculationResponseInterface
    {
        $response = $this->request(
            RestRequest::HTTP_METHOD_POST,
            '/calc/json',
            [$this->calculateRequestToPayload->execute($request)],
            $storeId
        );
        $data = $response['data'] ?? [];

        if (!is_array($data) || $data === []) {
            throw new ApiException(__('SAT Shipping API returned empty calculation result'));
        }

        return $this->responseMapper->mapCalculation(is_array($data[0] ?? null) ? $data[0] : $data);
    }

    /**
     * @inheritdoc
     */
    public function getBranches(?BranchRequestInterface $request = null, ?int $storeId = null): array
    {
        $queryParams = $request !== null ? $this->branchRequestToQueryParams->execute($request) : [];
        $response = $this->request(
            RestRequest::HTTP_METHOD_GET,
            '/main/json/getRsp',
            null,
            $storeId,
            $queryParams
        );

        return $this->responseMapper->mapBranches(is_array($response['data'] ?? null) ? $response['data'] : []);
    }

    /**
     * @inheritdoc
     */
    public function getTowns(TownRequestInterface $request, ?int $storeId = null): array
    {
        $queryParams = $this->townRequestToQueryParams->execute($request);
        $response = $this->request(
            RestRequest::HTTP_METHOD_GET,
            '/main/json/getTowns',
            null,
            $storeId,
            $queryParams
        );

        return $this->responseMapper->mapTowns(is_array($response['data'] ?? null) ? $response['data'] : []);
    }

    /**
     * @inheritdoc
     */
    public function createWaybill(WaybillRequestInterface $request, ?int $storeId = null): WaybillResponseInterface
    {
        $response = $this->request(
            RestRequest::HTTP_METHOD_POST,
            '/documents/nng/json/save',
            $this->waybillRequestToPayload->execute($request),
            $storeId
        );
        $data = $response['data'] ?? [];

        if (!is_array($data) || $data === []) {
            throw new ApiException(__('SAT Shipping API returned empty waybill result'));
        }

        return $this->responseMapper->mapWaybill(is_array($data[0] ?? null) ? $data[0] : $data);
    }

    /**
     * @inheritdoc
     */
    public function printWaybillLabel(string $ref, ?int $storeId = null): string
    {
        $path = '/documents/nng/json/print';
        $labelSize = $this->config->getLabelSize($storeId);
        $url = rtrim($this->config->getApiUrl($storeId), '/') . $path . '?' . http_build_query([
            'ref' => $ref,
            'apiKey' => $this->resolveApiKey($storeId),
            'label' => $labelSize,
        ]);

        $startedAt = microtime(true);
        $curl = $this->createCurlClient();
        $curl->addHeader('Accept', 'application/pdf');
        try {
            $curl->get($url);
        } catch (\Exception $e) {
            throw new ApiException(__('SAT Shipping API request failed: %1', $e->getMessage()));
        }

        $status = $curl->getStatus();
        $body = (string)$curl->getBody();
        $durationMs = (int)round((microtime(true) - $startedAt) * 1000);
        $isPdf = str_starts_with($body, '%PDF-');

        if ($this->config->isDebugEnabled($storeId)) {
            $this->debugLogger->logLabelApiCall($path, $ref, $labelSize, $status, $durationMs, strlen($body), $isPdf);
        }

        if ($status !== 200 || !$isPdf) {
            throw new ApiException(
                __('SAT Shipping API returned invalid label PDF (HTTP %1)', $status)
            );
        }

        return $body;
    }

    /**
     * @inheritdoc
     */
    public function getCounterparties(?CounterpartyListRequestInterface $request = null, ?int $storeId = null): array
    {
        $queryParams = [];
        $searchString = $request?->getSearchString();
        if ($searchString !== null && $searchString !== '') {
            $queryParams['searchString'] = $searchString;
        }

        $response = $this->request(
            RestRequest::HTTP_METHOD_GET,
            '/catalogs/Counterparty/json/list',
            null,
            $storeId,
            $queryParams
        );

        return $this->responseMapper->mapCounterparties(is_array($response['data'] ?? null) ? $response['data'] : []);
    }

    /**
     * @inheritdoc
     */
    public function saveCounterparty(
        CounterpartySaveRequestInterface $request,
        ?int $storeId = null
    ): CounterpartyResponseInterface {
        $response = $this->request(
            RestRequest::HTTP_METHOD_POST,
            '/catalogs/Counterparty/json/save',
            $this->counterpartySaveRequestToPayload->execute($request),
            $storeId
        );
        $data = $response['data'] ?? [];

        if (!is_array($data) || $data === []) {
            throw new ApiException(__('SAT Shipping API returned empty counterparty result'));
        }

        return $this->responseMapper->mapCounterparty(is_array($data[0] ?? null) ? $data[0] : $data);
    }

    /**
     * @param string $method
     * @param string $path
     * @param array|null $body request items for POST
     * @param int|null $storeId
     * @param array $query
     * @return array decoded response
     * @throws ApiException
     */
    private function request(
        string $method,
        string $path,
        ?array $body,
        ?int $storeId,
        array $query = []
    ): array {
        $url = rtrim($this->config->getApiUrl($storeId), '/') . $path;
        $safeQuery = $query;

        $query['apiKey'] = $this->resolveApiKey($storeId);
        $url .= '?' . http_build_query($query);

        $curl = $this->createCurlClient();
        $curl->addHeader('Content-Type', 'application/json');
        $curl->addHeader('Accept', 'application/json');

        $startedAt = microtime(true);
        try {
            if ($method === RestRequest::HTTP_METHOD_POST) {
                $curl->post($url, (string)json_encode($body ?? [], JSON_UNESCAPED_UNICODE));
            } else {
                $curl->get($url);
            }
        } catch (\Exception $e) {
            throw new ApiException(__('SAT Shipping API request failed: %1', $e->getMessage()));
        }
        $durationMs = (int)round((microtime(true) - $startedAt) * 1000);

        $status = $curl->getStatus();
        $response = json_decode((string)$curl->getBody(), true);

        if ($this->config->isDebugEnabled($storeId)) {
            $this->debugLogger->logApiCall($method, $path, $safeQuery, $body, $status, $durationMs, $response);
        }

        if ($status !== 200 || !is_array($response)) {
            throw new ApiException(
                __('SAT Shipping API returned unexpected response (HTTP %1)', $status)
            );
        }

        if (
            array_key_exists('success', $response)
            && $response['success'] !== true
            && $response['success'] !== 'true'
        ) {
            $error = is_array($response['error'] ?? null) ? $response['error'] : [];
            throw new ApiException(__('%1', $this->formatApiError($error)));
        }

        return $response;
    }

    /**
     * @param array<string, mixed> $error
     * @return string
     */
    private function formatApiError(array $error): string
    {
        $code = trim((string)($error['code'] ?? ''));
        $message = trim((string)($error['text'] ?? __('SAT Shipping API error')));
        $note = trim((string)($error['note'] ?? ''));
        $fields = is_array($error['fields'] ?? null) ? $error['fields'] : [];

        $details = [];
        $fieldMessages = [];
        foreach ($fields as $field => $fieldError) {
            $text = trim((string)$fieldError);
            if ($text !== '') {
                $details[] = sprintf('%s: %s', (string)$field, $text);
                $fieldMessages[] = $text;
            }
        }

        if ($note !== '' && !in_array($note, $fieldMessages, true)) {
            array_unshift($details, $note);
        }

        $prefix = $code !== '' ? sprintf('[%s] ', $code) : '';
        $suffix = $details !== [] ? sprintf(' (%s)', implode('; ', $details)) : '';

        return $prefix . $message . $suffix;
    }

    /**
     * @return Curl
     */
    private function createCurlClient(): Curl
    {
        $curl = $this->curlFactory->create();
        $curl->setTimeout($this->timeout);
        $curl->setOption(CURLOPT_CONNECTTIMEOUT, self::CONNECT_TIMEOUT);
        $curl->setOption(CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);

        return $curl;
    }

    /**
     * @param int|null $storeId
     * @return string
     * @throws ApiException
     */
    private function resolveApiKey(?int $storeId): string
    {
        $apiKey = $this->config->getApiKey($storeId);
        if ($apiKey !== '') {
            return $apiKey;
        }

        if ($this->config->isSandbox($storeId)) {
            return self::DEV_API_KEY;
        }

        throw new ApiException(__('SAT Shipping API key is required in production mode.'));
    }
}
