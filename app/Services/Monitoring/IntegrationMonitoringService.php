<?php

namespace App\Services\Monitoring;

use App\Models\ActivityLog;
use App\Models\DiagnosticBillingForwarding;
use App\Models\PharmacyOrderRequest;
use App\Models\PharmacyPosTransaction;
use App\Services\Audit\AuditLogger;
use App\Services\Pharmacy\Clients\SupplyRequestApiClient;
use App\Services\Pharmacy\SubsystemOrderIntegrationService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Monitors REAL DTCS external integrations & subsystem boundaries without inventing fake APIs.
 *
 * Security & Resilience:
 * - Never exposes API keys, bearer tokens, or credentials.
 * - Sanitizes all error strings.
 * - Connectivity checks use read-only `GET /catalog?per_page=1` ONLY when explicitly triggered
 *   (never POSTs requisitions or modifies synchronization state).
 */
class IntegrationMonitoringService
{
    public const PROBE_CACHE_KEY = 'dtcs_pms_supply_api_last_probe_v1';

    public function __construct(
        protected SupplyRequestApiClient $supplyApiClient
    ) {}

    /**
     * @return array{
     *   integrations: array<int, array<string, mixed>>,
     *   summary: array{total: int, connected: int, degraded: int, pending_contract: int, disabled: int},
     *   recent_errors: array<int, array<string, mixed>>,
     *   collected_at: string
     * }
     */
    public function getOverview(): array
    {
        $integrations = [
            $this->inspectPmsSupplyRequestApi(),
            $this->inspectDiagnosticBillingBoundary(),
            $this->inspectPharmacyInpatientBillingBoundary(),
        ];

        $summary = [
            'total'            => count($integrations),
            'connected'        => 0,
            'degraded'         => 0,
            'pending_contract' => 0,
            'disabled'         => 0,
        ];

        foreach ($integrations as $item) {
            match ($item['status_code']) {
                'connected'        => $summary['connected']++,
                'degraded', 'error' => $summary['degraded']++,
                'pending_contract' => $summary['pending_contract']++,
                default            => $summary['disabled']++,
            };
        }

        return [
            'integrations'  => $integrations,
            'summary'       => $summary,
            'recent_errors' => $this->collectRecentIntegrationErrors(),
            'collected_at'  => now()->toIso8601String(),
        ];
    }

    /**
     * Execute a read-only connectivity probe against the PMS Supply Subsystem API (`GET /catalog?per_page=1`).
     * Never submits requisitions or mutates local data.
     *
     * @return array<string, mixed>
     */
    public function probePmsSupplyApi(?int $userId = null): array
    {
        $startedAt = microtime(true);
        $result    = $this->supplyApiClient->fetchCatalog(['per_page' => 1]);
        $latencyMs = (int) max(1, round((microtime(true) - $startedAt) * 1000));

        $probeRecord = [
            'ok'          => (bool) ($result['ok'] ?? false),
            'http_status' => $result['http_status'] ?? null,
            'latency_ms'  => $latencyMs,
            'error'       => ! empty($result['error'])
                ? SubsystemOrderIntegrationService::sanitizeErrorMessage((string) $result['error'])
                : null,
            'probed_at'   => now()->toIso8601String(),
        ];

        Cache::put(self::PROBE_CACHE_KEY, $probeRecord, 3600);

        AuditLogger::log(
            action: $probeRecord['ok'] ? 'Integration Connectivity Probe Succeeded' : 'Integration Connectivity Probe Failed',
            module: ActivityLog::MODULE_INTEGRATIONS,
            description: sprintf(
                'Read-only connectivity probe executed against PMS Supply Subsystem API. HTTP Status: %s, Latency: %dms.%s',
                $probeRecord['http_status'] ?? 'N/A',
                $latencyMs,
                $probeRecord['error'] ? ' Error: ' . $probeRecord['error'] : ''
            ),
            severity: $probeRecord['ok'] ? ActivityLog::SEVERITY_INFO : ActivityLog::SEVERITY_WARNING,
            result: $probeRecord['ok'] ? ActivityLog::RESULT_SUCCESS : ActivityLog::RESULT_FAILED,
            userId: $userId,
            extra: [
                'actor_type'        => $userId ? 'user' : 'system',
                'activity_category' => 'Monitoring',
            ]
        );

        return $probeRecord;
    }

    /**
     * Inspect actual PMS Supply Request REST API integration state from config + pharmacy_order_requests.
     *
     * @return array<string, mixed>
     */
    protected function inspectPmsSupplyRequestApi(): array
    {
        $enabled     = $this->supplyApiClient->isEnabled();
        $configError = $this->supplyApiClient->validateConfiguration();
        $baseUrl     = $this->supplyApiClient->baseUrl();
        $safeHost    = $baseUrl !== '' ? (parse_url($baseUrl, PHP_URL_HOST) ?: 'Configured Endpoint') : 'Not configured';
        $lastProbe   = Cache::get(self::PROBE_CACHE_KEY);

        $totalTransmitted = 0;
        $acknowledged     = 0;
        $failed           = 0;
        $pendingOrStale   = 0;
        $lastSuccessAt    = null;
        $lastFailureAt    = null;
        $lastHttpStatus   = is_array($lastProbe) ? ($lastProbe['http_status'] ?? null) : null;
        $lastError        = is_array($lastProbe) ? ($lastProbe['error'] ?? null) : null;
        $lastSyncAt       = null;

        if (Schema::hasTable('pharmacy_order_requests')) {
            $totalTransmitted = PharmacyOrderRequest::where('integration_attempts', '>', 0)->count();
            $acknowledged     = PharmacyOrderRequest::whereNotNull('integration_acknowledged_at')->count();
            $failed           = PharmacyOrderRequest::whereIn('integration_status', [
                PharmacyOrderRequest::INTEGRATION_FAILED,
                PharmacyOrderRequest::INTEGRATION_INCOMPLETE_ACK,
                PharmacyOrderRequest::INTEGRATION_STALE_UNCERTAIN,
            ])->count();
            $pendingOrStale   = PharmacyOrderRequest::whereIn('integration_status', [
                PharmacyOrderRequest::INTEGRATION_PENDING,
                PharmacyOrderRequest::INTEGRATION_SENDING,
            ])->count();

            $lastSuccessAt = PharmacyOrderRequest::max('integration_acknowledged_at');
            $lastSyncAt    = PharmacyOrderRequest::max('external_status_synced_at');

            $latestFailRow = PharmacyOrderRequest::whereNotNull('integration_error')
                ->where('integration_error', '!=', '')
                ->orderByDesc('last_integration_attempt_at')
                ->first();

            if ($latestFailRow) {
                $lastFailureAt = $latestFailRow->last_integration_attempt_at?->toIso8601String();
                if (! $lastError) {
                    $lastError = SubsystemOrderIntegrationService::sanitizeErrorMessage((string) $latestFailRow->integration_error);
                }
            }

            if ($lastHttpStatus === null) {
                $latestHttpRow = PharmacyOrderRequest::whereNotNull('last_integration_http_status')
                    ->orderByDesc('last_integration_attempt_at')
                    ->first();
                $lastHttpStatus = $latestHttpRow?->last_integration_http_status;
            }
        }

        if (! $enabled) {
            $statusLabel = 'Disabled';
            $statusCode  = 'disabled';
        } elseif ($configError !== null) {
            $statusLabel = 'Misconfigured';
            $statusCode  = 'degraded';
            $lastError   = SubsystemOrderIntegrationService::sanitizeErrorMessage($configError);
        } elseif (is_array($lastProbe) && ($lastProbe['ok'] ?? false) === false) {
            $statusLabel = 'Connection Error';
            $statusCode  = 'error';
        } elseif ($failed > 0 && $acknowledged === 0) {
            $statusLabel = 'Degraded';
            $statusCode  = 'degraded';
        } else {
            $statusLabel = (is_array($lastProbe) && ($lastProbe['ok'] ?? false)) || $acknowledged > 0
                ? 'Connected'
                : 'Configured (Awaiting Probe / Traffic)';
            $statusCode  = 'connected';
        }

        return [
            'key'                    => 'pms_supply_api',
            'name'                   => 'PMS Supply Request REST API',
            'subsystem'              => 'PMS',
            'type'                   => 'Outbound HTTPS REST API (X-API-Key Auth)',
            'endpoint_host'          => $safeHost,
            'status_label'           => $statusLabel,
            'status_code'            => $statusCode,
            'can_probe'              => true,
            'polling_enabled'        => $this->supplyApiClient->isPollingEnabled(),
            'last_success_at'        => $lastSuccessAt ?? (is_array($lastProbe) && ($lastProbe['ok'] ?? false) ? $lastProbe['probed_at'] : null),
            'last_failure_at'        => $lastFailureAt ?? (is_array($lastProbe) && ! ($lastProbe['ok'] ?? true) ? $lastProbe['probed_at'] : null),
            'last_http_status'       => $lastHttpStatus,
            'last_sync_at'           => $lastSyncAt,
            'sync_status'            => $this->supplyApiClient->isPollingEnabled() ? 'Status Polling Enabled' : 'Manual / On-Demand Sync',
            'metrics'                => [
                'transmitted'  => $totalTransmitted,
                'acknowledged' => $acknowledged,
                'failed'       => $failed,
                'pending'      => $pendingOrStale,
            ],
            'last_error'             => $lastError,
            'last_probe'             => $lastProbe,
        ];
    }

    /**
     * Inspect DTCS LIS/RIS Diagnostic Billing Forwarding boundary.
     *
     * @return array<string, mixed>
     */
    protected function inspectDiagnosticBillingBoundary(): array
    {
        $queued    = 0;
        $confirmed = 0;
        $failed    = 0;
        $lastSync  = null;

        if (Schema::hasTable('diagnostic_billing_forwardings')) {
            $queued    = DiagnosticBillingForwarding::whereIn('forwarding_status', ['Queued', 'Pending', 'Not Forwarded'])->count();
            $confirmed = DiagnosticBillingForwarding::whereIn('forwarding_status', ['Confirmed', 'Forwarded'])->count();
            $failed    = DiagnosticBillingForwarding::where('forwarding_status', 'Failed')->count();
            $lastSync  = DiagnosticBillingForwarding::max('confirmed_by_external_at') ?? DiagnosticBillingForwarding::max('updated_at');
        }

        return [
            'key'              => 'dtcs_diagnostic_billing',
            'name'             => 'LIS & RIS Hospital Billing Forwarding Boundary',
            'subsystem'        => 'LIS / RIS',
            'type'             => 'Internal Staging Boundary (External Billing API Pending)',
            'endpoint_host'    => 'Pending External Billing Contract',
            'status_label'     => 'Pending External Contract',
            'status_code'      => 'pending_contract',
            'can_probe'        => false,
            'polling_enabled'  => false,
            'last_success_at'  => $lastSync,
            'last_failure_at'  => null,
            'last_http_status' => null,
            'last_sync_at'     => $lastSync,
            'sync_status'      => 'DTCS-side Staging Active; External Webhook Pending',
            'metrics'          => [
                'transmitted'  => $queued + $confirmed + $failed,
                'acknowledged' => $confirmed,
                'failed'       => $failed,
                'pending'      => $queued,
            ],
            'last_error'       => null,
            'last_probe'       => null,
        ];
    }

    /**
     * Inspect PMS Inpatient Billing Forwarding boundary.
     *
     * @return array<string, mixed>
     */
    protected function inspectPharmacyInpatientBillingBoundary(): array
    {
        $queued    = 0;
        $confirmed = 0;

        if (Schema::hasTable('pharmacy_pos_transactions') && Schema::hasColumn('pharmacy_pos_transactions', 'billing_forwarding_status')) {
            $queued    = PharmacyPosTransaction::whereIn('billing_forwarding_status', ['Pending Billing', 'Queued'])->count();
            $confirmed = PharmacyPosTransaction::whereIn('billing_forwarding_status', ['Forwarded', 'Confirmed', 'Billed'])->count();
        }

        return [
            'key'              => 'pms_inpatient_billing',
            'name'             => 'PMS Inpatient Billing Forwarding Boundary',
            'subsystem'        => 'PMS',
            'type'             => 'Internal Staging Boundary (External Billing API Pending)',
            'endpoint_host'    => 'Pending External Billing Contract',
            'status_label'     => 'Pending External Contract',
            'status_code'      => 'pending_contract',
            'can_probe'        => false,
            'polling_enabled'  => false,
            'last_success_at'  => null,
            'last_failure_at'  => null,
            'last_http_status' => null,
            'last_sync_at'     => null,
            'sync_status'      => 'Local Inpatient Charge Staging',
            'metrics'          => [
                'transmitted'  => $queued + $confirmed,
                'acknowledged' => $confirmed,
                'failed'       => 0,
                'pending'      => $queued,
            ],
            'last_error'       => null,
            'last_probe'       => null,
        ];
    }

    /**
     * Collect recent sanitized integration errors from real records.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function collectRecentIntegrationErrors(): array
    {
        $errors = [];

        if (Schema::hasTable('pharmacy_order_requests')) {
            $rows = PharmacyOrderRequest::whereNotNull('integration_error')
                ->where('integration_error', '!=', '')
                ->orderByDesc('last_integration_attempt_at')
                ->limit(10)
                ->get();

            foreach ($rows as $row) {
                $errors[] = [
                    'integration' => 'PMS Supply Request REST API',
                    'reference'   => $row->order_reference,
                    'http_status' => $row->last_integration_http_status,
                    'status'      => $row->integration_status,
                    'message'     => SubsystemOrderIntegrationService::sanitizeErrorMessage((string) $row->integration_error),
                    'occurred_at' => $row->last_integration_attempt_at?->toIso8601String(),
                ];
            }
        }

        return $errors;
    }
}
