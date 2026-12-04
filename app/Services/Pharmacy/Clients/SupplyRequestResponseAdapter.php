<?php

namespace App\Services\Pharmacy\Clients;

use App\Services\Pharmacy\SubsystemOrderIntegrationService;

/**
 * Isolated response parsing adapter for the receiving supply subsystem REST API.
 *
 * Strict contract discipline:
 * - Never fabricates receiver identifiers (e.g., never invents a fake requisition_number on real HTTP 2xx).
 * - Never silently treats incomplete or unparseable responses as successful integration.
 * - Keeps GET /requisitions/{requisition_number} and GET /catalog field extraction isolated in one place
 *   so exact receiver response envelopes can be finalized without touching business logic.
 */
class SupplyRequestResponseAdapter
{
    /**
     * Parse a 2xx response from `POST /requisitions`.
     *
     * Requires a verified non-empty `requisition_number` (either top-level or inside `data`)
     * before returning `outcome = 'acknowledged'`. If missing, returns `outcome = 'incomplete_ack'`
     * so PMS flags the request for manual verification rather than silently succeeding.
     *
     * @return array{
     *   outcome: 'acknowledged'|'incomplete_ack',
     *   http_status: int,
     *   requisition_number: string|null,
     *   initial_status: string|null,
     *   error: string|null
     * }
     */
    public function parsePostRequisitionResponse(int $httpStatus, mixed $decodedBody): array
    {
        if (! is_array($decodedBody)) {
            return [
                'outcome'            => 'incomplete_ack',
                'http_status'        => $httpStatus,
                'requisition_number' => null,
                'initial_status'     => null,
                'error'              => "Receiver returned HTTP {$httpStatus} with a non-JSON or empty response body (missing requisition_number). Verify whether the request was stored on the receiving subsystem before retrying.",
            ];
        }

        $reqNoKey   = (string) config('pharmacy.supply_request_api.response_keys.requisition_number', 'requisition_number');
        $statusKey  = (string) config('pharmacy.supply_request_api.response_keys.status', 'status');

        $requisitionNumber = $this->extractStringField($decodedBody, $reqNoKey);
        $initialStatus     = $this->extractStringField($decodedBody, $statusKey);

        if ($requisitionNumber === null) {
            return [
                'outcome'            => 'incomplete_ack',
                'http_status'        => $httpStatus,
                'requisition_number' => null,
                'initial_status'     => $initialStatus,
                'error'              => "Receiver returned HTTP {$httpStatus} without a verified [{$reqNoKey}] identifier. Verify whether the request was stored on the receiving subsystem before retrying.",
            ];
        }

        return [
            'outcome'            => 'acknowledged',
            'http_status'        => $httpStatus,
            'requisition_number' => mb_substr($requisitionNumber, 0, 128),
            'initial_status'     => $initialStatus,
            'error'              => null,
        ];
    }

    /**
     * Parse a 2xx response from `GET /requisitions/{requisition_number}`.
     *
     * Isolated behind this adapter until the receiver confirms the complete GET response JSON schema.
     * Returns `parsed = false` whenever a verified status string cannot be extracted.
     *
     * @return array{
     *   parsed: bool,
     *   http_status: int,
     *   requisition_number: string|null,
     *   status: string|null,
     *   error: string|null
     * }
     */
    public function parseGetRequisitionResponse(int $httpStatus, mixed $decodedBody): array
    {
        if (! is_array($decodedBody)) {
            return [
                'parsed'             => false,
                'http_status'        => $httpStatus,
                'requisition_number' => null,
                'status'             => null,
                'error'              => "GET requisition response returned HTTP {$httpStatus} with non-JSON body.",
            ];
        }

        $reqNoKey  = (string) config('pharmacy.supply_request_api.response_keys.requisition_number', 'requisition_number');
        $statusKey = (string) config('pharmacy.supply_request_api.response_keys.status', 'status');

        $status            = $this->extractStringField($decodedBody, $statusKey);
        $requisitionNumber = $this->extractStringField($decodedBody, $reqNoKey);

        if ($status === null) {
            return [
                'parsed'             => false,
                'http_status'        => $httpStatus,
                'requisition_number' => $requisitionNumber,
                'status'             => null,
                'error'              => "GET requisition response returned HTTP {$httpStatus} without a recognized [{$statusKey}] string field.",
            ];
        }

        return [
            'parsed'             => true,
            'http_status'        => $httpStatus,
            'requisition_number' => $requisitionNumber !== null ? mb_substr($requisitionNumber, 0, 128) : null,
            'status'             => $status,
            'error'              => null,
        ];
    }

    /**
     * Safely inspect a 2xx response from `GET /catalog` without mutating PMS products.
     * Extracts pagination metadata when explicitly returned without fabricating missing keys.
     *
     * @return array{
     *   parsed: bool,
     *   http_status: int,
     *   items: array<int, array<string, mixed>>,
     *   pagination: array<string, mixed>|null,
     *   error: string|null
     * }
     */
    public function parseCatalogResponse(int $httpStatus, mixed $decodedBody): array
    {
        if (! is_array($decodedBody)) {
            return [
                'parsed'      => false,
                'http_status' => $httpStatus,
                'items'       => [],
                'pagination'  => null,
                'error'       => "GET catalog response returned HTTP {$httpStatus} with non-JSON body.",
            ];
        }

        $rows = null;
        if (array_is_list($decodedBody)) {
            $rows = $decodedBody;
        } elseif (isset($decodedBody['data']) && is_array($decodedBody['data']) && array_is_list($decodedBody['data'])) {
            $rows = $decodedBody['data'];
        } elseif (isset($decodedBody['items']) && is_array($decodedBody['items']) && array_is_list($decodedBody['items'])) {
            $rows = $decodedBody['items'];
        }

        if ($rows === null) {
            return [
                'parsed'      => false,
                'http_status' => $httpStatus,
                'items'       => [],
                'pagination'  => null,
                'error'       => "GET catalog response returned HTTP {$httpStatus} with an unrecognized JSON structure.",
            ];
        }

        $pagination = null;
        if (isset($decodedBody['meta']) && is_array($decodedBody['meta'])) {
            $pagination = $decodedBody['meta'];
        } elseif (isset($decodedBody['current_page']) || isset($decodedBody['total'])) {
            $pagination = array_filter([
                'current_page' => $decodedBody['current_page'] ?? null,
                'last_page'    => $decodedBody['last_page'] ?? null,
                'per_page'     => $decodedBody['per_page'] ?? null,
                'total'        => $decodedBody['total'] ?? null,
            ], fn ($v) => $v !== null);
        }

        $objects = array_values(array_filter($rows, fn ($row) => is_array($row)));

        return [
            'parsed'      => true,
            'http_status' => $httpStatus,
            'items'       => $objects,
            'pagination'  => $pagination,
            'error'       => null,
        ];
    }

    /**
     * Safely inspect a 2xx response from `GET /requisitions` for read-only reconciliation.
     *
     * @return array{
     *   parsed: bool,
     *   http_status: int,
     *   requisitions: array<int, array<string, mixed>>,
     *   error: string|null
     * }
     */
    public function parseRequisitionListResponse(int $httpStatus, mixed $decodedBody): array
    {
        if (! is_array($decodedBody)) {
            return [
                'parsed'       => false,
                'http_status'  => $httpStatus,
                'requisitions' => [],
                'error'        => "GET requisitions response returned HTTP {$httpStatus} with non-JSON body.",
            ];
        }

        $rows = null;
        if (array_is_list($decodedBody)) {
            $rows = $decodedBody;
        } elseif (isset($decodedBody['data']) && is_array($decodedBody['data']) && array_is_list($decodedBody['data'])) {
            $rows = $decodedBody['data'];
        } elseif (isset($decodedBody['requisitions']) && is_array($decodedBody['requisitions']) && array_is_list($decodedBody['requisitions'])) {
            $rows = $decodedBody['requisitions'];
        }

        if ($rows === null) {
            return [
                'parsed'       => false,
                'http_status'  => $httpStatus,
                'requisitions' => [],
                'error'        => "GET requisitions response returned HTTP {$httpStatus} with an unrecognized JSON structure.",
            ];
        }

        return [
            'parsed'       => true,
            'http_status'  => $httpStatus,
            'requisitions' => array_values(array_filter($rows, fn ($row) => is_array($row))),
            'error'        => null,
        ];
    }

    /**
     * Extract a concise, secret-redacted error summary from a non-2xx receiver HTTP response.
     */
    public function extractErrorMessage(int $httpStatus, mixed $decodedBody, string $rawBody = ''): string
    {
        $parts = [];

        if (is_array($decodedBody)) {
            foreach (['message', 'error', 'detail'] as $key) {
                if (isset($decodedBody[$key]) && is_string($decodedBody[$key]) && trim($decodedBody[$key]) !== '') {
                    $parts[] = trim($decodedBody[$key]);
                    break;
                }
            }

            if (isset($decodedBody['errors']) && is_array($decodedBody['errors'])) {
                $flatErrors = [];
                foreach ($decodedBody['errors'] as $field => $msgs) {
                    if (is_array($msgs)) {
                        $first = reset($msgs);
                        if (is_string($first) && trim($first) !== '') {
                            $flatErrors[] = "{$field}: " . trim($first);
                        }
                    } elseif (is_string($msgs) && trim($msgs) !== '') {
                        $flatErrors[] = "{$field}: " . trim($msgs);
                    }
                }
                if (! empty($flatErrors)) {
                    $parts[] = implode('; ', array_slice($flatErrors, 0, 5));
                }
            }
        }

        if (empty($parts) && trim($rawBody) !== '') {
            $parts[] = mb_substr(trim(strip_tags($rawBody)), 0, 250);
        }

        $summary = ! empty($parts)
            ? "HTTP {$httpStatus}: " . implode(' — ', $parts)
            : "Receiving subsystem rejected request with HTTP {$httpStatus}.";

        return SubsystemOrderIntegrationService::sanitizeErrorMessage($summary);
    }

    /**
     * Strictly inspect top-level or `data.<key>` for a non-empty scalar string.
     *
     * @param  array<string, mixed>  $decoded
     */
    protected function extractStringField(array $decoded, string $key): ?string
    {
        if (isset($decoded[$key]) && is_scalar($decoded[$key])) {
            $val = trim((string) $decoded[$key]);
            if ($val !== '') {
                return $val;
            }
        }

        if (isset($decoded['data']) && is_array($decoded['data']) && isset($decoded['data'][$key]) && is_scalar($decoded['data'][$key])) {
            $val = trim((string) $decoded['data'][$key]);
            if ($val !== '') {
                return $val;
            }
        }

        return null;
    }
}
