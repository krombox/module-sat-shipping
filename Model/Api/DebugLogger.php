<?php

declare(strict_types=1);

namespace Krombox\SatShipping\Model\Api;

use Psr\Log\LoggerInterface;

class DebugLogger
{
    private const DIRECTORY_PATHS = ['/main/json/getRsp', '/main/json/getTowns'];
    private const COUNTERPARTY_PATHS = ['/catalogs/Counterparty/json/list', '/catalogs/Counterparty/json/save'];
    private const SENSITIVE_KEYS = [
        'apikey' => true,
        'phone' => true,
        'recipientphone' => true,
        'senderphone' => true,
        'deliveryphone' => true,
        'contactrecipient' => true,
        'contactsender' => true,
        'contactperson' => true,
        'address' => true,
        'recipientaddress' => true,
        'senderaddress' => true,
        'email' => true,
        'searchstring' => true,
    ];

    /**
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param string $method
     * @param string $path
     * @param array<string, mixed> $query
     * @param array<mixed>|null $body
     * @param int $status
     * @param int $durationMs
     * @param mixed $response
     * @return void
     */
    public function logApiCall(
        string $method,
        string $path,
        array $query,
        ?array $body,
        int $status,
        int $durationMs,
        mixed $response
    ): void {
        $maskDescription = in_array($path, self::COUNTERPARTY_PATHS, true);
        $context = [
            'method' => $method,
            'path' => $path,
            'query' => $this->maskSensitiveData($query, $maskDescription),
            'status' => $status,
            'duration_ms' => $durationMs,
        ];

        if (in_array($path, self::DIRECTORY_PATHS, true)) {
            $data = is_array($response) ? ($response['data'] ?? null) : null;
            $context['response_count'] = is_array($data) ? count($data) : 0;
        } else {
            $context['request'] = $this->maskSensitiveData($body, $maskDescription);
            $context['response'] = $this->maskSensitiveData($response, $maskDescription);
        }

        $this->logger->debug('SAT Shipping API request', $context);
    }

    /**
     * @param string $path
     * @param string $ref
     * @param string $labelSize
     * @param int $status
     * @param int $durationMs
     * @param int $responseBytes
     * @param bool $isPdf
     * @return void
     */
    public function logLabelApiCall(
        string $path,
        string $ref,
        string $labelSize,
        int $status,
        int $durationMs,
        int $responseBytes,
        bool $isPdf
    ): void {
        $this->logger->debug('SAT Shipping API request', [
            'method' => 'GET',
            'path' => $path,
            'query' => [
                'ref' => $ref,
                'label' => $labelSize,
            ],
            'status' => $status,
            'duration_ms' => $durationMs,
            'response_bytes' => $responseBytes,
            'is_pdf' => $isPdf,
        ]);
    }

    /**
     * @param mixed $data
     * @param bool $maskDescription
     * @return mixed
     */
    private function maskSensitiveData(mixed $data, bool $maskDescription = false): mixed
    {
        if (!is_array($data)) {
            return $data;
        }

        $masked = [];
        foreach ($data as $key => $value) {
            $normalizedKey = is_string($key) ? strtolower($key) : '';
            $isSensitive = $normalizedKey !== '' && (
                isset(self::SENSITIVE_KEYS[$normalizedKey])
                || ($maskDescription && $normalizedKey === 'description')
            );

            if ($isSensitive && !is_array($value)) {
                $masked[$key] = $value !== null && $value !== '' ? '***' : $value;
            } elseif (is_array($value)) {
                $masked[$key] = $this->maskSensitiveData($value, $maskDescription);
            } else {
                $masked[$key] = $value;
            }
        }

        return $masked;
    }
}
