<?php

namespace App\Services\Pharmacy;

use App\Models\ActivityLog;
use App\Models\PharmacyOrderRequest;
use App\Services\Pharmacy\Clients\SupplyRequestApiClient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Orchestrates outbound Supply Request REST API transmission, duplicate prevention,
 * stale-transmission recovery, incomplete-response protection, and safe retries for PMS.
 *
 * Transport priority:
 * 1. Explicit static `$transportHandler` (automated test simulations).
 * 2. Live `SupplyRequestApiClient` (`POST /requisitions`) when `SUPPLY_REQUEST_API_ENABLED=true`
 *    and `SUPPLY_REQUEST_API_KEY` + `SUPPLY_REQUEST_API_BASE_URL` are configured.
 * 3. Safe boundary fallback (`Pending Subsystem Integration`) when API transmission is disabled.
 *
 * Invariants:
 * - Never holds DB transactions open across network calls (two-phase locking).
 * - API acknowledgment NEVER approves, unlocks physical receiving, or modifies inventory.
 * - Incomplete HTTP 2xx responses missing a verified receiver identifier are NEVER silently
 *   treated as successful integration.
 * - Connection/timeout errors transition to manual verification rather than blindly auto-resending.
 */
class SubsystemOrderIntegrationService
{
    /**
     * HTTP status codes that represent client/auth/validation contract failures
     * and MUST NEVER be retried automatically.
     */
    public const NON_RETRYABLE_HTTP_STATUSES = [400, 401, 403, 404, 422];

    /**
     * Optional subsystem integration callback for test simulation.
     *
     * @var callable|null
     */
    protected static $transportHandler = null;

    public function __construct(
        protected ?SupplyRequestApiClient $apiClient = null
    ) {
        $this->apiClient ??= new SupplyRequestApiClient();
    }

    public static function useTransport(?callable $handler): void
    {
        self::$transportHandler = $handler;
    }

    public static function useGateway(?callable $handler): void
    {
        self::$transportHandler = $handler;
    }

    public static function simulateSuccess(?string $externalRef = null, int $httpStatus = 200): void
    {
        self::$transportHandler = function (PharmacyOrderRequest $order) use ($externalRef, $httpStatus) {
            return [
                'success'            => true,
                'http_status'        => $httpStatus,
                'external_reference' => $externalRef ?: ('SUB-ACK-' . date('Ymd') . '-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT)),
            ];
        };
    }

    public static function simulateFailure(
        string $errorMessage = 'Destination subsystem integration endpoint unavailable.',
        ?int $httpStatus = 503
    ): void {
        self::$transportHandler = function () use ($errorMessage, $httpStatus) {
            return [
                'success'     => false,
                'http_status' => $httpStatus,
                'error'       => $errorMessage,
            ];
        };
    }

    public static function resetTransport(): void
    {
        self::$transportHandler = null;
    }

    /**
     * Determine whether an HTTP status code is eligible for automatic retry.
     * Validation and authentication failures (400, 401, 403, 404, 422) are NEVER auto-retried.
     */
    public static function isRetryableHttpStatus(?int $httpStatus): bool
    {
        if ($httpStatus === null) {
            return true;
        }

        return ! in_array($httpStatus, self::NON_RETRYABLE_HTTP_STATUSES, true);
    }

    /**
     * Strip potential secrets, API keys, or authorization tokens before storing/logging errors.
     */
    public static function sanitizeErrorMessage(?string $message): string
    {
        $clean = trim((string) $message);
        if ($clean === '') {
            return 'Failed to transmit supply request to destination subsystem.';
        }

        $configuredKey = trim((string) config('pharmacy.supply_request_api.api_key', ''));
        if ($configuredKey !== '') {
            $clean = str_replace($configuredKey, '[REDACTED]', $clean);
        }

        $patterns = [
            '/Bearer\s+[A-Za-z0-9\-\._~\+\/]+=*/i'                                                => 'Bearer [REDACTED]',
            '/(x-api-key|api[_-]?key|authorization|token|secret|password)\s*[:=]\s*[^\s,;\]\}]+/i' => '$1=[REDACTED]',
        ];

        $clean = preg_replace(array_keys($patterns), array_values($patterns), $clean) ?? $clean;

        return mb_substr($clean, 0, 1000);
    }

    protected function hasActiveTransport(): bool
    {
        return self::$transportHandler !== null || $this->apiClient->isEnabled();
    }

    /**
     * Attempt to transmit a submitted supply request using two-phase row-locked orchestration.
     */
    public function transmitOrder(PharmacyOrderRequest $order, ?int $actorId = null): PharmacyOrderRequest
    {
        $resolvedActorId = $actorId ?: Auth::id() ?: (int) $order->requested_by;

        // Phase 1: Short transactional lock to verify eligibility and claim `Sending`
        $claim = DB::transaction(function () use ($order, $resolvedActorId) {
            /** @var PharmacyOrderRequest $locked */
            $locked = PharmacyOrderRequest::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($locked->isAcknowledgedBySubsystem()) {
                return ['action' => 'noop', 'order' => $locked];
            }

            if (in_array($locked->status, [
                PharmacyOrderRequest::STATUS_CANCELLED,
                PharmacyOrderRequest::STATUS_REJECTED,
                PharmacyOrderRequest::STATUS_FULFILLED,
            ], true)) {
                return ['action' => 'noop', 'order' => $locked];
            }

            $idempotencyKey = $locked->idempotency_key ?: $locked->buildDeterministicIdempotencyKey();

            if ($locked->integration_status === PharmacyOrderRequest::INTEGRATION_SENDING) {
                if ($locked->isTransmissionStale()) {
                    $this->applyStaleRecoveryLocked($locked, $idempotencyKey, $resolvedActorId);

                    return ['action' => 'stale_recovered', 'order' => $locked->fresh()];
                }

                return ['action' => 'in_flight', 'order' => $locked];
            }

            if ($locked->requiresManualVerificationBeforeRetry()) {
                return ['action' => 'noop', 'order' => $locked];
            }

            if (! $this->hasActiveTransport()) {
                $locked->update([
                    'status'             => PharmacyOrderRequest::STATUS_SUBMITTED,
                    'integration_status' => PharmacyOrderRequest::INTEGRATION_PENDING,
                    'idempotency_key'    => $idempotencyKey,
                    'integration_error'  => null,
                    'submitted_at'       => $locked->submitted_at ?: now(),
                ]);

                return ['action' => 'pending_contract', 'order' => $locked->fresh()];
            }

            $locked->update([
                'status'                      => PharmacyOrderRequest::STATUS_SUBMITTED,
                'integration_status'          => PharmacyOrderRequest::INTEGRATION_SENDING,
                'idempotency_key'             => $idempotencyKey,
                'integration_attempts'        => (int) $locked->integration_attempts + 1,
                'last_integration_attempt_at' => now(),
                'integration_error'           => null,
                'submitted_at'                => $locked->submitted_at ?: now(),
            ]);

            return ['action' => 'dispatch', 'order' => $locked->fresh(['items', 'requestedByUser'])];
        });

        if ($claim['action'] !== 'dispatch') {
            return $claim['order'];
        }

        return $this->executeClaimedDispatch($claim['order'], $resolvedActorId);
    }

    /**
     * Explicitly recover a request stuck in `Sending` past the stale timeout without auto-resending it.
     */
    public function recoverStaleTransmission(
        PharmacyOrderRequest $order,
        ?int $actorId = null,
        ?int $staleTimeoutSeconds = null
    ): PharmacyOrderRequest {
        $resolvedActorId = $actorId ?: Auth::id() ?: (int) $order->requested_by;

        return DB::transaction(function () use ($order, $resolvedActorId, $staleTimeoutSeconds) {
            /** @var PharmacyOrderRequest $locked */
            $locked = PharmacyOrderRequest::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($locked->integration_status !== PharmacyOrderRequest::INTEGRATION_SENDING) {
                throw ValidationException::withMessages([
                    'integration' => "Supply Request [{$locked->order_reference}] is not stuck in Sending state (current integration status: {$locked->integration_status}).",
                ]);
            }

            if (! $locked->isTransmissionStale($staleTimeoutSeconds)) {
                $timeout = $staleTimeoutSeconds ?? PharmacyOrderRequest::STALE_SENDING_TIMEOUT_SECONDS;
                throw ValidationException::withMessages([
                    'integration' => "Supply Request [{$locked->order_reference}] is currently in-flight and has not exceeded the {$timeout}-second stale timeout. Please wait before recovering.",
                ]);
            }

            $idempotencyKey = $locked->idempotency_key ?: $locked->buildDeterministicIdempotencyKey();
            $this->applyStaleRecoveryLocked($locked, $idempotencyKey, $resolvedActorId);

            return $locked->fresh();
        });
    }

    /**
     * Safely retry outbound transmission for a Submitted, unacknowledged supply request.
     */
    public function retryOrder(
        PharmacyOrderRequest $order,
        ?int $actorId = null,
        bool $confirmStaleVerification = false,
        bool $isAutomatic = false,
        ?int $staleTimeoutSeconds = null
    ): PharmacyOrderRequest {
        $resolvedActorId = $actorId ?: Auth::id() ?: (int) $order->requested_by;

        $claim = DB::transaction(function () use (
            $order,
            $resolvedActorId,
            $confirmStaleVerification,
            $isAutomatic,
            $staleTimeoutSeconds
        ) {
            /** @var PharmacyOrderRequest $locked */
            $locked = PharmacyOrderRequest::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PharmacyOrderRequest::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'integration' => "Supply Request [{$locked->order_reference}] has status [{$locked->status}] and cannot be retried.",
                ]);
            }

            if ($locked->isAcknowledgedBySubsystem()) {
                throw ValidationException::withMessages([
                    'integration' => "Supply Request [{$locked->order_reference}] has already been acknowledged by the receiving subsystem (Ref: {$locked->external_subsystem_reference}). Duplicate retry blocked.",
                ]);
            }

            if ($locked->integration_status === PharmacyOrderRequest::INTEGRATION_SENDING) {
                if (! $locked->isTransmissionStale($staleTimeoutSeconds)) {
                    throw ValidationException::withMessages([
                        'integration' => "Supply Request [{$locked->order_reference}] is currently being transmitted. Please wait for the active attempt to finish.",
                    ]);
                }

                $idempotencyKey = $locked->idempotency_key ?: $locked->buildDeterministicIdempotencyKey();
                $this->applyStaleRecoveryLocked($locked, $idempotencyKey, $resolvedActorId);

                return ['action' => 'stale_requires_verification', 'order' => $locked->fresh()];
            }

            if (
                $locked->requiresManualVerificationBeforeRetry()
                && ! $confirmStaleVerification
            ) {
                throw ValidationException::withMessages([
                    'integration' => "Previous transmission for [{$locked->order_reference}] had an uncertain or incomplete outcome and may already have reached the receiving subsystem. Please confirm verification before manually retrying with Idempotency Key [{$locked->idempotency_key}].",
                ]);
            }

            if ($isAutomatic && ! self::isRetryableHttpStatus($locked->last_integration_http_status)) {
                throw ValidationException::withMessages([
                    'integration' => "Automatic retry blocked for [{$locked->order_reference}]: HTTP {$locked->last_integration_http_status} indicates a validation or authentication error that requires correction before retrying.",
                ]);
            }

            $idempotencyKey = $locked->idempotency_key ?: $locked->buildDeterministicIdempotencyKey();

            if (! $this->hasActiveTransport()) {
                $locked->update([
                    'integration_status' => PharmacyOrderRequest::INTEGRATION_PENDING,
                    'idempotency_key'    => $idempotencyKey,
                    'integration_error'  => null,
                ]);

                return ['action' => 'pending_contract', 'order' => $locked->fresh()];
            }

            $locked->update([
                'integration_status'          => PharmacyOrderRequest::INTEGRATION_SENDING,
                'idempotency_key'             => $idempotencyKey,
                'integration_attempts'        => (int) $locked->integration_attempts + 1,
                'last_integration_attempt_at' => now(),
                'integration_error'           => null,
            ]);

            return ['action' => 'dispatch', 'order' => $locked->fresh(['items', 'requestedByUser'])];
        });

        if ($claim['action'] === 'stale_requires_verification') {
            throw ValidationException::withMessages([
                'integration' => "Stale in-flight transmission for [{$order->order_reference}] has been recovered to 'Transmission Stale — Verification Needed' without resending. Verify on the receiving subsystem before confirming a manual retry.",
            ]);
        }

        if ($claim['action'] !== 'dispatch') {
            return $claim['order'];
        }

        return $this->executeClaimedDispatch($claim['order'], $resolvedActorId);
    }

    /**
     * Phase 2 (HTTP/transport outside DB lock) + Phase 3 (atomic result persistence & audit log).
     */
    protected function executeClaimedDispatch(PharmacyOrderRequest $claimedOrder, int $actorId): PharmacyOrderRequest
    {
        $normalized = null;

        try {
            if (self::$transportHandler !== null) {
                $handler = self::$transportHandler;
                $raw     = $handler($claimedOrder);
                $normalized = $this->normalizeCallbackResult($claimedOrder, $raw);
            } else {
                $normalized = $this->apiClient->submitRequisition($claimedOrder);
            }
        } catch (\Throwable $e) {
            $normalized = [
                'outcome'            => 'failed',
                'http_status'        => null,
                'requisition_number' => null,
                'initial_status'     => null,
                'error'              => self::sanitizeErrorMessage($e->getMessage()),
            ];
        }

        return DB::transaction(function () use ($claimedOrder, $actorId, $normalized) {
            /** @var PharmacyOrderRequest $locked */
            $locked = PharmacyOrderRequest::where('id', $claimedOrder->id)->lockForUpdate()->firstOrFail();

            $outcome    = $normalized['outcome'] ?? 'failed';
            $httpStatus = isset($normalized['http_status']) ? (int) $normalized['http_status'] : null;

            if ($outcome === 'acknowledged') {
                $reqNo = mb_substr(trim((string) $normalized['requisition_number']), 0, 128);

                // CRITICAL: API acknowledgment keeps procurement status at `Submitted`.
                // It NEVER implies approval, physical receipt, fulfillment, or inventory change.
                $update = [
                    'status'                       => PharmacyOrderRequest::STATUS_SUBMITTED,
                    'integration_status'           => PharmacyOrderRequest::INTEGRATION_ACKNOWLEDGED,
                    'external_subsystem_reference' => $reqNo,
                    'external_requisition_number'  => $reqNo,
                    'integration_acknowledged_at'  => now(),
                    'last_integration_http_status' => $httpStatus ?? 200,
                    'integration_error'            => null,
                ];

                // If the POST response returned an explicitly verified `pending_approval` status, record it safely
                $initialStatus = isset($normalized['initial_status']) ? strtolower(trim((string) $normalized['initial_status'])) : null;
                if ($initialStatus === PharmacyOrderRequest::EXTERNAL_STATUS_PENDING_APPROVAL) {
                    $update['external_subsystem_status'] = PharmacyOrderRequest::EXTERNAL_STATUS_PENDING_APPROVAL;
                    $update['external_status_synced_at'] = now();
                }

                $locked->update($update);

                ActivityLog::create([
                    'user_id'       => $actorId,
                    'action'        => 'Pharmacy Supply Request API Acknowledged',
                    'module'        => 'Pharmacy',
                    'description'   => "Outbound transmission acknowledged for Supply Request [{$locked->order_reference}] (PMS ID: {$locked->id}, Attempt #{$locked->integration_attempts}, HTTP " . ($httpStatus ?? 200) . ", Requisition: {$reqNo}, Idempotency Key: {$locked->idempotency_key}). Status remains Submitted awaiting approval; inventory unchanged.",
                    'loggable_type' => PharmacyOrderRequest::class,
                    'loggable_id'   => $locked->id,
                    'ip_address'    => request()?->ip(),
                    'logged_at'     => now(),
                ]);

                return $locked->fresh();
            }

            if ($outcome === 'incomplete_ack') {
                $sanitizedError = self::sanitizeErrorMessage($normalized['error'] ?? null);

                $locked->update([
                    'status'                       => PharmacyOrderRequest::STATUS_SUBMITTED,
                    'integration_status'           => PharmacyOrderRequest::INTEGRATION_INCOMPLETE_ACK,
                    'last_integration_http_status' => $httpStatus,
                    'integration_error'            => $sanitizedError,
                ]);

                ActivityLog::create([
                    'user_id'       => $actorId,
                    'action'        => 'Pharmacy Supply Request Incomplete API Response',
                    'module'        => 'Pharmacy',
                    'severity'      => ActivityLog::SEVERITY_WARNING,
                    'description'   => "Incomplete 2xx API response for Supply Request [{$locked->order_reference}] (PMS ID: {$locked->id}, Attempt #{$locked->integration_attempts}, HTTP " . ($httpStatus ?? 'N/A') . ", Idempotency Key: {$locked->idempotency_key}): {$sanitizedError}",
                    'loggable_type' => PharmacyOrderRequest::class,
                    'loggable_id'   => $locked->id,
                    'ip_address'    => request()?->ip(),
                    'logged_at'     => now(),
                ]);

                return $locked->fresh();
            }

            if ($outcome === 'uncertain_timeout') {
                $sanitizedError = self::sanitizeErrorMessage($normalized['error'] ?? null);

                $locked->update([
                    'status'                       => PharmacyOrderRequest::STATUS_SUBMITTED,
                    'integration_status'           => PharmacyOrderRequest::INTEGRATION_STALE_UNCERTAIN,
                    'last_integration_http_status' => null,
                    'integration_error'            => $sanitizedError,
                ]);

                ActivityLog::create([
                    'user_id'       => $actorId,
                    'action'        => 'Pharmacy Supply Request API Timeout (Verification Required)',
                    'module'        => 'Pharmacy',
                    'severity'      => ActivityLog::SEVERITY_WARNING,
                    'description'   => "Uncertain timeout during transmission for Supply Request [{$locked->order_reference}] (PMS ID: {$locked->id}, Attempt #{$locked->integration_attempts}, Idempotency Key: {$locked->idempotency_key}): {$sanitizedError}",
                    'loggable_type' => PharmacyOrderRequest::class,
                    'loggable_id'   => $locked->id,
                    'ip_address'    => request()?->ip(),
                    'logged_at'     => now(),
                ]);

                return $locked->fresh();
            }

            // Standard failed HTTP / client / server error
            $sanitizedError = self::sanitizeErrorMessage($normalized['error'] ?? null);

            $locked->update([
                'status'                       => PharmacyOrderRequest::STATUS_SUBMITTED,
                'integration_status'           => PharmacyOrderRequest::INTEGRATION_FAILED,
                'last_integration_http_status' => $httpStatus,
                'integration_error'            => $sanitizedError,
            ]);

            $httpLabel = $httpStatus !== null ? "HTTP {$httpStatus}" : 'No HTTP Response';
            ActivityLog::create([
                'user_id'       => $actorId,
                'action'        => 'Pharmacy Supply Request API Transmission Failed',
                'module'        => 'Pharmacy',
                'severity'      => ActivityLog::SEVERITY_WARNING,
                'description'   => "Outbound transmission failed for Supply Request [{$locked->order_reference}] (PMS ID: {$locked->id}, Attempt #{$locked->integration_attempts}, {$httpLabel}, Idempotency Key: {$locked->idempotency_key}): {$sanitizedError}",
                'loggable_type' => PharmacyOrderRequest::class,
                'loggable_id'   => $locked->id,
                'ip_address'    => request()?->ip(),
                'logged_at'     => now(),
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Normalize legacy test-callback arrays into the unified transport result shape.
     *
     * @return array{
     *   outcome: 'acknowledged'|'incomplete_ack'|'uncertain_timeout'|'failed',
     *   http_status: int|null,
     *   requisition_number: string|null,
     *   initial_status: string|null,
     *   error: string|null
     * }
     */
    protected function normalizeCallbackResult(PharmacyOrderRequest $order, mixed $raw): array
    {
        if (! is_array($raw)) {
            return [
                'outcome'            => 'failed',
                'http_status'        => null,
                'requisition_number' => null,
                'initial_status'     => null,
                'error'              => 'Invalid transport callback response.',
            ];
        }

        if (isset($raw['outcome'])) {
            return [
                'outcome'            => $raw['outcome'],
                'http_status'        => isset($raw['http_status']) ? (int) $raw['http_status'] : null,
                'requisition_number' => $raw['requisition_number'] ?? ($raw['external_reference'] ?? null),
                'initial_status'     => $raw['initial_status'] ?? null,
                'error'              => $raw['error'] ?? null,
            ];
        }

        if (! empty($raw['success'])) {
            $ref = ! empty($raw['requisition_number'])
                ? trim((string) $raw['requisition_number'])
                : (! empty($raw['external_reference']) ? trim((string) $raw['external_reference']) : ('SUB-ACK-' . $order->id));

            return [
                'outcome'            => 'acknowledged',
                'http_status'        => isset($raw['http_status']) ? (int) $raw['http_status'] : 200,
                'requisition_number' => $ref,
                'initial_status'     => $raw['initial_status'] ?? null,
                'error'              => null,
            ];
        }

        return [
            'outcome'            => 'failed',
            'http_status'        => isset($raw['http_status']) ? (int) $raw['http_status'] : null,
            'requisition_number' => null,
            'initial_status'     => null,
            'error'              => $raw['error'] ?? 'Failed to transmit supply request to destination subsystem.',
        ];
    }

    /**
     * Transition a locked stale `Sending` record into `Transmission Stale — Verification Needed`
     * without resending it.
     */
    protected function applyStaleRecoveryLocked(
        PharmacyOrderRequest $locked,
        string $idempotencyKey,
        int $actorId
    ): void {
        $warning = sprintf(
            'Previous transmission attempt (#%d) timed out or was interrupted before an acknowledgment was recorded. Verify whether PMS Request #%d (%s) already reached the receiving subsystem before retrying. Preserved Idempotency Key: %s.',
            (int) $locked->integration_attempts,
            (int) $locked->id,
            $locked->order_reference,
            $idempotencyKey
        );

        $locked->update([
            'integration_status' => PharmacyOrderRequest::INTEGRATION_STALE_UNCERTAIN,
            'idempotency_key'    => $idempotencyKey,
            'integration_error'  => $warning,
        ]);

        ActivityLog::create([
            'user_id'       => $actorId,
            'action'        => 'Pharmacy Supply Request Stale Transmission Recovered',
            'module'        => 'Pharmacy',
            'severity'      => ActivityLog::SEVERITY_WARNING,
            'description'   => "Recovered stale Sending lock for Supply Request [{$locked->order_reference}] (PMS ID: {$locked->id}, Idempotency Key: {$idempotencyKey}) to manual verification without auto-resending.",
            'loggable_type' => PharmacyOrderRequest::class,
            'loggable_id'   => $locked->id,
            'ip_address'    => request()?->ip(),
            'logged_at'     => now(),
        ]);
    }
}
