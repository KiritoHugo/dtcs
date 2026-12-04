<?php

namespace App\Services\Pharmacy\Clients;

use App\Models\PharmacyOrderRequest;
use App\Services\Pharmacy\DTOs\SupplyRequestOutboundPayload;
use App\Services\Pharmacy\SubsystemOrderIntegrationService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Outbound REST API client for the confirmed receiving supply subsystem:
 *   Base URL: config('pharmacy.supply_request_api.base_url')  (HTTPS required)
 *   Auth:     X-API-Key: <SUPPLY_SUBSYSTEM_API_KEY>
 *   Endpoints:
 *     - GET  /catalog (?search=&in_stock_only=&per_page=)
 *     - POST /requisitions
 *     - GET  /requisitions
 *     - GET  /requisitions/{requisition_number}
 *
 * Security & Resilience:
 * - Never hardcodes API keys; reads strictly from config/env.
 * - Enforces HTTPS base URL and validates configuration before transmission.
 * - Never exposes API keys in returned arrays, errors, exceptions, or logs.
 * - Never automatically retries uncertain network timeouts (`ConnectionException`).
 */
class SupplyRequestApiClient
{
    public function __construct(
        protected ?SupplyRequestResponseAdapter $responseAdapter = null
    ) {
        $this->responseAdapter ??= new SupplyRequestResponseAdapter();
    }

    public function isEnabled(): bool
    {
        return (bool) config('pharmacy.supply_request_api.enabled', false);
    }

    /**
     * Validate API configuration prior to any outbound request.
     * Returns null when valid, or a sanitized error description when misconfigured.
     */
    public function validateConfiguration(): ?string
    {
        if (! $this->isEnabled()) {
            return 'Supply Subsystem API integration is currently disabled (SUPPLY_SUBSYSTEM_API_ENABLED=false).';
        }

        $url = $this->baseUrl();
        if ($url === '') {
            return 'Missing SUPPLY_SUBSYSTEM_API_BASE_URL configuration.';
        }

        if (! str_starts_with(strtolower($url), 'https://')) {
            return 'Invalid SUPPLY_SUBSYSTEM_API_BASE_URL configuration: HTTPS is required.';
        }

        if ($this->apiKey() === '') {
            return 'Missing SUPPLY_SUBSYSTEM_API_KEY configuration. Configure the API key in .env before transmitting.';
        }

        return null;
    }

    public function isConfigured(): bool
    {
        return $this->validateConfiguration() === null;
    }

    public function isPollingEnabled(): bool
    {
        return $this->isConfigured()
            && (bool) config('pharmacy.supply_request_api.polling_enabled', false);
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('pharmacy.supply_request_api.base_url', ''), '/');
    }

    protected function apiKey(): string
    {
        return trim((string) config('pharmacy.supply_request_api.api_key', ''));
    }

    protected function buildRequest(): PendingRequest
    {
        $timeout        = max(1, (int) config('pharmacy.supply_request_api.timeout', 30));
        $connectTimeout = max(1, (int) config('pharmacy.supply_request_api.connect_timeout', 10));

        return Http::baseUrl($this->baseUrl())
            ->acceptJson()
            ->withHeaders([
                'X-API-Key' => $this->apiKey(),
            ])
            ->connectTimeout($connectTimeout)
            ->timeout($timeout);
    }

    /**
     * Transmit a submitted PMS Supply Request via `POST /requisitions`.
     *
     * @return array{
     *   outcome: 'acknowledged'|'incomplete_ack'|'uncertain_timeout'|'failed',
     *   http_status: int|null,
     *   requisition_number: string|null,
     *   initial_status: string|null,
     *   error: string|null
     * }
     */
    public function submitRequisition(PharmacyOrderRequest $order): array
    {
        if ($configError = $this->validateConfiguration()) {
            return [
                'outcome'            => 'failed',
                'http_status'        => null,
                'requisition_number' => null,
                'initial_status'     => null,
                'error'              => $configError,
            ];
        }

        $payload = SupplyRequestOutboundPayload::fromOrder($order)->toArray();

        try {
            $response = $this->buildRequest()
                ->asJson()
                ->post('/requisitions', $payload);
        } catch (ConnectionException $e) {
            return [
                'outcome'            => 'uncertain_timeout',
                'http_status'        => null,
                'requisition_number' => null,
                'initial_status'     => null,
                'error'              => SubsystemOrderIntegrationService::sanitizeErrorMessage(
                    'Outbound HTTP request timed out or connection was interrupted before a response was received. Verify whether PMS Request #'
                    . $order->id . ' (' . $order->order_reference . ') already reached the receiving subsystem before retrying. Detail: '
                    . $e->getMessage()
                ),
            ];
        } catch (\Throwable $e) {
            return [
                'outcome'            => 'failed',
                'http_status'        => null,
                'requisition_number' => null,
                'initial_status'     => null,
                'error'              => SubsystemOrderIntegrationService::sanitizeErrorMessage($e->getMessage()),
            ];
        }

        $httpStatus  = $response->status();
        $decodedBody = $response->json();

        if ($response->successful()) {
            return $this->responseAdapter->parsePostRequisitionResponse($httpStatus, $decodedBody);
        }

        return [
            'outcome'            => 'failed',
            'http_status'        => $httpStatus,
            'requisition_number' => null,
            'initial_status'     => null,
            'error'              => $this->responseAdapter->extractErrorMessage($httpStatus, $decodedBody, $response->body()),
        ];
    }

    /**
     * Fetch requisition details from `GET /requisitions/{requisition_number}`.
     *
     * @return array{
     *   ok: bool,
     *   parsed: bool,
     *   http_status: int|null,
     *   requisition_number: string|null,
     *   status: string|null,
     *   error: string|null
     * }
     */
    public function fetchRequisition(string $requisitionNumber): array
    {
        if ($configError = $this->validateConfiguration()) {
            return [
                'ok'                 => false,
                'parsed'             => false,
                'http_status'        => null,
                'requisition_number' => null,
                'status'             => null,
                'error'              => $configError,
            ];
        }

        try {
            $response = $this->buildRequest()
                ->get('/requisitions/' . rawurlencode(trim($requisitionNumber)));
        } catch (ConnectionException $e) {
            return [
                'ok'                 => false,
                'parsed'             => false,
                'http_status'        => null,
                'requisition_number' => null,
                'status'             => null,
                'error'              => SubsystemOrderIntegrationService::sanitizeErrorMessage('Status poll timed out: ' . $e->getMessage()),
            ];
        } catch (\Throwable $e) {
            return [
                'ok'                 => false,
                'parsed'             => false,
                'http_status'        => null,
                'requisition_number' => null,
                'status'             => null,
                'error'              => SubsystemOrderIntegrationService::sanitizeErrorMessage($e->getMessage()),
            ];
        }

        $httpStatus  = $response->status();
        $decodedBody = $response->json();

        if (! $response->successful()) {
            return [
                'ok'                 => false,
                'parsed'             => false,
                'http_status'        => $httpStatus,
                'requisition_number' => null,
                'status'             => null,
                'error'              => $this->responseAdapter->extractErrorMessage($httpStatus, $decodedBody, $response->body()),
            ];
        }

        $parsed = $this->responseAdapter->parseGetRequisitionResponse($httpStatus, $decodedBody);

        return array_merge(['ok' => $parsed['parsed']], $parsed);
    }

    /**
     * Fetch the receiving subsystem's external catalog via `GET /catalog`.
     * Confirmed optional query parameters: `search`, `in_stock_only`, `per_page`.
     * Never modifies `pharmacy_products` or PMS inventory.
     *
     * @param  array{search?: string|null, in_stock_only?: bool|int|null, per_page?: int|null}  $filters
     * @return array{
     *   ok: bool,
     *   parsed: bool,
     *   http_status: int|null,
     *   items: array<int, array<string, mixed>>,
     *   pagination: array<string, mixed>|null,
     *   error: string|null
     * }
     */
    public function fetchCatalog(array $filters = []): array
    {
        if ($configError = $this->validateConfiguration()) {
            return [
                'ok'          => false,
                'parsed'      => false,
                'http_status' => null,
                'items'       => [],
                'pagination'  => null,
                'error'       => $configError,
            ];
        }

        $query = [];
        if (isset($filters['search']) && trim((string) $filters['search']) !== '') {
            $query['search'] = trim((string) $filters['search']);
        }
        if (array_key_exists('in_stock_only', $filters) && $filters['in_stock_only'] !== null && $filters['in_stock_only'] !== '') {
            $query['in_stock_only'] = filter_var($filters['in_stock_only'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }
        if (isset($filters['per_page']) && (int) $filters['per_page'] > 0) {
            $query['per_page'] = min(100, max(1, (int) $filters['per_page']));
        }

        try {
            $response = $this->buildRequest()->get('/catalog', $query);
        } catch (\Throwable $e) {
            return [
                'ok'          => false,
                'parsed'      => false,
                'http_status' => null,
                'items'       => [],
                'pagination'  => null,
                'error'       => SubsystemOrderIntegrationService::sanitizeErrorMessage($e->getMessage()),
            ];
        }

        $httpStatus  = $response->status();
        $decodedBody = $response->json();

        if (! $response->successful()) {
            return [
                'ok'          => false,
                'parsed'      => false,
                'http_status' => $httpStatus,
                'items'       => [],
                'pagination'  => null,
                'error'       => $this->responseAdapter->extractErrorMessage($httpStatus, $decodedBody, $response->body()),
            ];
        }

        $parsed = $this->responseAdapter->parseCatalogResponse($httpStatus, $decodedBody);

        return array_merge(['ok' => $parsed['parsed']], $parsed);
    }

    /**
     * List pharmacy requisitions via `GET /requisitions` for read-only reconciliation.
     * Never overwrites PMS orders or creates duplicate local requests.
     *
     * @param  array<string, mixed>  $query
     * @return array{
     *   ok: bool,
     *   parsed: bool,
     *   http_status: int|null,
     *   requisitions: array<int, array<string, mixed>>,
     *   error: string|null
     * }
     */
    public function listRequisitions(array $query = []): array
    {
        if ($configError = $this->validateConfiguration()) {
            return [
                'ok'           => false,
                'parsed'       => false,
                'http_status'  => null,
                'requisitions' => [],
                'error'        => $configError,
            ];
        }

        try {
            $response = $this->buildRequest()->get('/requisitions', $query);
        } catch (\Throwable $e) {
            return [
                'ok'           => false,
                'parsed'       => false,
                'http_status'  => null,
                'requisitions' => [],
                'error'        => SubsystemOrderIntegrationService::sanitizeErrorMessage($e->getMessage()),
            ];
        }

        $httpStatus  = $response->status();
        $decodedBody = $response->json();

        if (! $response->successful()) {
            return [
                'ok'           => false,
                'parsed'       => false,
                'http_status'  => $httpStatus,
                'requisitions' => [],
                'error'        => $this->responseAdapter->extractErrorMessage($httpStatus, $decodedBody, $response->body()),
            ];
        }

        $parsed = $this->responseAdapter->parseRequisitionListResponse($httpStatus, $decodedBody);

        return array_merge(['ok' => $parsed['parsed']], $parsed);
    }
}
