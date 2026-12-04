<?php

namespace App\Services\Pharmacy;

use App\Models\ActivityLog;
use App\Models\PharmacyOrderRequest;
use App\Services\Pharmacy\Clients\SupplyRequestApiClient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Synchronizes confirmed receiving-subsystem statuses from:
 *   GET /requisitions/{requisition_number}
 * into PMS `PharmacyOrderRequest` state safely and idempotently.
 *
 * Confirmed receiver API status values:
 * - `pending_approval` -> PMS Submitted / Awaiting Approval (`isReadyForReceiving() === false`)
 * - `approved`         -> PMS Approved / Preparing (`isReadyForReceiving() === false` until `issued`)
 * - `issued`           -> PMS Issued / To Receive (`isReadyForReceiving() === true`, subject to existing receiving auth & validations)
 * - `acknowledged`     -> Receiver-side completion tracking ONLY (`external_subsystem_status = 'acknowledged'`, `external_acknowledged_at`);
 *                         NEVER auto-creates receiving records, inventory batches, stock movements, or forces `status = Fulfilled`
 * - `rejected`         -> PMS Rejected (guarded against overwriting received/fulfilled orders)
 * - `cancelled`        -> PMS Cancelled (respects transition guards & audit rules; never cancels Partially Fulfilled / Fulfilled)
 *
 * Note: Live polling via `pollRequisitionStatus()` remains disabled by default
 * (`SUPPLY_REQUEST_API_POLLING_ENABLED=false`) and keeps response field parsing isolated inside
 * `SupplyRequestResponseAdapter` until the receiver confirms the complete GET response JSON schema.
 */
class SupplyRequestStatusSyncService
{
    public function __construct(
        protected ?SupplyRequestApiClient $apiClient = null
    ) {
        $this->apiClient ??= new SupplyRequestApiClient();
    }

    /**
     * Poll `GET /requisitions/{requisition_number}` through the isolated response adapter
     * and synchronize the confirmed status if polling is explicitly enabled.
     *
     * Never activates polling when `SUPPLY_REQUEST_API_POLLING_ENABLED=false`.
     * Never forces transitions when response structure is unparseable or missing `status`.
     *
     * @return array{
     *   polled: bool,
     *   order: PharmacyOrderRequest,
     *   changed: bool,
     *   duplicate_poll: bool,
     *   unknown_status: bool,
     *   transition_blocked: bool,
     *   message: string
     * }
     */
    public function pollRequisitionStatus(
        PharmacyOrderRequest $order,
        ?int $actorId = null
    ): array {
        if (! $this->apiClient->isPollingEnabled()) {
            return [
                'polled'             => false,
                'order'              => $order,
                'changed'            => false,
                'duplicate_poll'     => false,
                'unknown_status'     => false,
                'transition_blocked' => false,
                'message'            => 'Status polling is disabled (SUPPLY_REQUEST_API_POLLING_ENABLED=false) pending confirmed GET response JSON schema.',
            ];
        }

        $reqNo = trim((string) ($order->external_requisition_number ?? ''));
        if ($reqNo === '') {
            return [
                'polled'             => false,
                'order'              => $order,
                'changed'            => false,
                'duplicate_poll'     => false,
                'unknown_status'     => false,
                'transition_blocked' => false,
                'message'            => "Cannot poll status for [{$order->order_reference}]: no receiver requisition_number recorded yet.",
            ];
        }

        $response = $this->apiClient->fetchRequisition($reqNo);
        $resolvedActorId = $actorId ?: Auth::id() ?: (int) $order->requested_by;

        if (! $response['ok'] || ! $response['parsed'] || $response['status'] === null) {
            $errMsg = SubsystemOrderIntegrationService::sanitizeErrorMessage($response['error'] ?? 'Unparseable GET requisition status response.');
            ActivityLog::create([
                'user_id'       => $resolvedActorId,
                'action'        => 'Pharmacy Supply Request Status Poll Failed',
                'module'        => 'Pharmacy',
                'severity'      => ActivityLog::SEVERITY_WARNING,
                'description'   => "Status poll for Supply Request [{$order->order_reference}] (Requisition: {$reqNo}) could not be parsed or failed: {$errMsg}",
                'loggable_type' => PharmacyOrderRequest::class,
                'loggable_id'   => $order->id,
                'ip_address'    => request()?->ip(),
                'logged_at'     => now(),
            ]);

            return [
                'polled'             => true,
                'order'              => $order->fresh(),
                'changed'            => false,
                'duplicate_poll'     => false,
                'unknown_status'     => false,
                'transition_blocked' => false,
                'message'            => $errMsg,
            ];
        }

        $syncResult = $this->syncStatus(
            $order,
            $response['status'],
            $response['requisition_number'] ?: $reqNo,
            $resolvedActorId,
            ['http_status' => $response['http_status']]
        );

        return array_merge(['polled' => true], $syncResult);
    }

    /**
     * Read-only reconciliation against `GET /requisitions` results.
     * Matches local PMS requests using confirmed `external_reference`, `requisition_number`,
     * or `pms_request_id`. NEVER overwrites PMS orders and NEVER creates duplicate PMS requests.
     *
     * @param  array<int, array<string, mixed>>  $externalRequisitions
     * @return array{
     *   matched: array<int, array<string, mixed>>,
     *   unmatched_external: array<int, array<string, mixed>>,
     *   missing_local_requisition_number: array<int, array<string, mixed>>,
     *   status_differences: array<int, array<string, mixed>>
     * }
     */
    public function reconcileFromRequisitionList(array $externalRequisitions): array
    {
        $reqNoKey  = (string) config('pharmacy.supply_request_api.response_keys.requisition_number', 'requisition_number');
        $statusKey = (string) config('pharmacy.supply_request_api.response_keys.status', 'status');

        $matched                    = [];
        $unmatchedExternal          = [];
        $missingLocalReqNo          = [];
        $statusDifferences          = [];

        foreach ($externalRequisitions as $row) {
            if (! is_array($row)) {
                continue;
            }

            $extRef   = isset($row['external_reference']) && is_scalar($row['external_reference']) ? trim((string) $row['external_reference']) : null;
            $extReqNo = isset($row[$reqNoKey]) && is_scalar($row[$reqNoKey]) ? trim((string) $row[$reqNoKey]) : null;
            $pmsId    = isset($row['pms_request_id']) && is_numeric($row['pms_request_id']) ? (int) $row['pms_request_id'] : null;
            $extStat  = isset($row[$statusKey]) && is_scalar($row[$statusKey]) ? strtolower(trim((string) $row[$statusKey])) : null;

            $local = null;
            if ($extRef !== null && $extRef !== '') {
                $local = PharmacyOrderRequest::where('order_reference', $extRef)->first();
            }
            if (! $local && $extReqNo !== null && $extReqNo !== '') {
                $local = PharmacyOrderRequest::where('external_requisition_number', $extReqNo)->first();
            }
            if (! $local && $pmsId !== null && $pmsId > 0) {
                $local = PharmacyOrderRequest::find($pmsId);
            }

            if (! $local) {
                $unmatchedExternal[] = [
                    'pms_request_id'     => $pmsId,
                    'external_reference' => $extRef,
                    'requisition_number' => $extReqNo,
                    'external_status'    => $extStat,
                ];
                continue;
            }

            $entry = [
                'pms_request_id'              => (int) $local->id,
                'pms_request_number'          => $local->order_reference,
                'local_status'                => $local->status,
                'local_requisition_number'    => $local->external_requisition_number,
                'local_external_status'       => $local->external_subsystem_status,
                'receiver_requisition_number' => $extReqNo,
                'receiver_status'             => $extStat,
            ];
            $matched[] = $entry;

            if (empty($local->external_requisition_number) && $extReqNo !== null && $extReqNo !== '') {
                $missingLocalReqNo[] = $entry;
            }

            if ($extStat !== null && $extStat !== '' && $local->external_subsystem_status !== $extStat) {
                $statusDifferences[] = $entry;
            }
        }

        return [
            'matched'                          => $matched,
            'unmatched_external'               => $unmatchedExternal,
            'missing_local_requisition_number' => $missingLocalReqNo,
            'status_differences'               => $statusDifferences,
        ];
    }
    /**
     * Synchronize a single confirmed API status value into the locked PMS Supply Request.
     *
     * @param  array{
     *   approved_by_name?: string|null,
     *   approval_notes?: string|null,
     *   cancellation_reason?: string|null,
     *   rejection_reason?: string|null,
     *   http_status?: int|null
     * } $context
     * @return array{
     *   order: PharmacyOrderRequest,
     *   changed: bool,
     *   duplicate_poll: bool,
     *   unknown_status: bool,
     *   transition_blocked: bool,
     *   message: string
     * }
     */
    public function syncStatus(
        PharmacyOrderRequest $order,
        string $apiStatus,
        ?string $requisitionNumber = null,
        ?int $actorId = null,
        array $context = []
    ): array {
        $normalizedApiStatus = strtolower(trim($apiStatus));
        $cleanReqNo          = $requisitionNumber !== null && trim($requisitionNumber) !== ''
            ? mb_substr(trim($requisitionNumber), 0, 128)
            : null;
        $resolvedActorId     = $actorId ?: Auth::id() ?: (int) $order->requested_by;

        return DB::transaction(function () use (
            $order,
            $apiStatus,
            $normalizedApiStatus,
            $cleanReqNo,
            $resolvedActorId,
            $context
        ) {
            /** @var PharmacyOrderRequest $locked */
            $locked = PharmacyOrderRequest::where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $now = now();

            // Preserve original PMS Request ID, order_reference, items, and idempotency_key.
            // Record receiver's requisition_number for subsequent status polling.
            $recordedReqNo = $cleanReqNo ?: $locked->external_requisition_number;
            $reqNoChanged  = $cleanReqNo !== null && $cleanReqNo !== $locked->external_requisition_number;

            // 1. Handle unknown API status safely: log unexpected value, do NOT force any transition
            if (! in_array($normalizedApiStatus, PharmacyOrderRequest::EXTERNAL_STATUSES, true)) {
                $safeRaw = mb_substr(preg_replace('/[\r\n\t]+/', ' ', trim($apiStatus)) ?? '', 0, 120);

                $update = [
                    'external_status_synced_at' => $now,
                ];
                if ($reqNoChanged) {
                    $update['external_requisition_number'] = $recordedReqNo;
                    if (empty($locked->external_subsystem_reference)) {
                        $update['external_subsystem_reference'] = $recordedReqNo;
                    }
                }
                if (isset($context['http_status'])) {
                    $update['last_integration_http_status'] = (int) $context['http_status'];
                }

                $locked->update($update);

                ActivityLog::create([
                    'user_id'       => $resolvedActorId,
                    'action'        => 'Pharmacy Supply Request Unknown API Status',
                    'module'        => 'Pharmacy',
                    'severity'      => ActivityLog::SEVERITY_WARNING,
                    'description'   => "Received unexpected API status [{$safeRaw}] for Supply Request [{$locked->order_reference}] (PMS ID: {$locked->id}, Requisition: " . ($recordedReqNo ?: 'N/A') . "). Current PMS status [{$locked->status}] preserved without forced transition.",
                    'loggable_type' => PharmacyOrderRequest::class,
                    'loggable_id'   => $locked->id,
                    'ip_address'    => request()?->ip(),
                    'logged_at'     => $now,
                ]);

                return [
                    'order'              => $locked->fresh(),
                    'changed'            => false,
                    'duplicate_poll'     => false,
                    'unknown_status'     => true,
                    'transition_blocked' => false,
                    'message'            => "Unknown receiver API status [{$safeRaw}] logged safely; PMS status unchanged.",
                ];
            }

            // 2. Prevent repeated polling with the same API status from duplicating ActivityLogs
            if ($locked->external_subsystem_status === $normalizedApiStatus && ! $reqNoChanged) {
                $pollUpdate = ['external_status_synced_at' => $now];
                if (isset($context['http_status'])) {
                    $pollUpdate['last_integration_http_status'] = (int) $context['http_status'];
                }
                $locked->update($pollUpdate);

                return [
                    'order'              => $locked->fresh(),
                    'changed'            => false,
                    'duplicate_poll'     => true,
                    'unknown_status'     => false,
                    'transition_blocked' => false,
                    'message'            => "Status [{$normalizedApiStatus}] already synchronized for [{$locked->order_reference}]; no duplicate log created.",
                ];
            }

            $previousStatus    = $locked->status;
            $previousExtStatus = $locked->external_subsystem_status;
            $baseUpdate        = [
                'external_status_synced_at' => $now,
            ];
            if ($recordedReqNo !== null) {
                $baseUpdate['external_requisition_number'] = $recordedReqNo;
                if (empty($locked->external_subsystem_reference)) {
                    $baseUpdate['external_subsystem_reference'] = $recordedReqNo;
                }
            }
            if (isset($context['http_status'])) {
                $baseUpdate['last_integration_http_status'] = (int) $context['http_status'];
            }

            // 3. Apply exact confirmed status mappings with strict transition & receiving safety
            $outcome = $this->resolveStatusTransition($locked, $normalizedApiStatus, $context, $now);

            if ($outcome['blocked']) {
                $locked->update($baseUpdate);

                ActivityLog::create([
                    'user_id'       => $resolvedActorId,
                    'action'        => 'Pharmacy Supply Request Status Sync Blocked',
                    'module'        => 'Pharmacy',
                    'severity'      => ActivityLog::SEVERITY_WARNING,
                    'description'   => "Blocked invalid status sync [{$normalizedApiStatus}] for Supply Request [{$locked->order_reference}] (PMS ID: {$locked->id}, Current PMS Status: {$previousStatus}, Requisition: " . ($recordedReqNo ?: 'N/A') . "): {$outcome['reason']}",
                    'loggable_type' => PharmacyOrderRequest::class,
                    'loggable_id'   => $locked->id,
                    'ip_address'    => request()?->ip(),
                    'logged_at'     => $now,
                ]);

                return [
                    'order'              => $locked->fresh(),
                    'changed'            => false,
                    'duplicate_poll'     => false,
                    'unknown_status'     => false,
                    'transition_blocked' => true,
                    'message'            => $outcome['reason'],
                ];
            }

            $updatePayload = array_merge($baseUpdate, [
                'external_subsystem_status' => $normalizedApiStatus,
            ], $outcome['updates']);

            $locked->update($updatePayload);
            $fresh = $locked->fresh();

            ActivityLog::create([
                'user_id'       => $resolvedActorId,
                'action'        => 'Pharmacy Supply Request Status Synchronized',
                'module'        => 'Pharmacy',
                'description'   => sprintf(
                    'Synchronized Supply Request [%s] (PMS ID: %d, Requisition: %s) from receiver status [%s -> %s]; PMS status [%s -> %s]. %s',
                    $fresh->order_reference,
                    (int) $fresh->id,
                    $recordedReqNo ?: 'N/A',
                    $previousExtStatus ?: 'none',
                    $normalizedApiStatus,
                    $previousStatus,
                    $fresh->status,
                    $outcome['audit_note']
                ),
                'loggable_type' => PharmacyOrderRequest::class,
                'loggable_id'   => $fresh->id,
                'ip_address'    => request()?->ip(),
                'logged_at'     => $now,
            ]);

            return [
                'order'              => $fresh,
                'changed'            => true,
                'duplicate_poll'     => false,
                'unknown_status'     => false,
                'transition_blocked' => false,
                'message'            => $outcome['audit_note'],
            ];
        });
    }

    /**
     * Validate and compute safe PMS updates for each of the 6 confirmed API statuses.
     *
     * @param  array<string, mixed>  $context
     * @return array{blocked: bool, reason: string, updates: array<string, mixed>, audit_note: string}
     */
    protected function resolveStatusTransition(
        PharmacyOrderRequest $locked,
        string $apiStatus,
        array $context,
        \Illuminate\Support\Carbon $now
    ): array {
        $current = $locked->status;

        switch ($apiStatus) {
            case PharmacyOrderRequest::EXTERNAL_STATUS_PENDING_APPROVAL:
                if (! in_array($current, [
                    PharmacyOrderRequest::STATUS_SUBMITTED,
                    PharmacyOrderRequest::STATUS_UNDER_REVIEW,
                    PharmacyOrderRequest::STATUS_RECEIVED,
                ], true)) {
                    return [
                        'blocked'    => true,
                        'reason'     => "Cannot revert PMS status [{$current}] back to Submitted / Awaiting Approval.",
                        'updates'    => [],
                        'audit_note' => '',
                    ];
                }

                return [
                    'blocked'    => false,
                    'reason'     => '',
                    'updates'    => [
                        'status' => PharmacyOrderRequest::STATUS_SUBMITTED,
                    ],
                    'audit_note' => 'Awaiting approval at receiving subsystem; not eligible for physical receiving; inventory unchanged.',
                ];

            case PharmacyOrderRequest::EXTERNAL_STATUS_APPROVED:
                if (! in_array($current, [
                    PharmacyOrderRequest::STATUS_SUBMITTED,
                    PharmacyOrderRequest::STATUS_UNDER_REVIEW,
                    PharmacyOrderRequest::STATUS_RECEIVED,
                    PharmacyOrderRequest::STATUS_APPROVED,
                ], true)) {
                    return [
                        'blocked'    => true,
                        'reason'     => "Cannot transition PMS status [{$current}] to Approved (Preparing).",
                        'updates'    => [],
                        'audit_note' => '',
                    ];
                }

                $updates = [
                    'status' => PharmacyOrderRequest::STATUS_APPROVED,
                ];
                if ($locked->approved_at === null) {
                    $updates['approved_at'] = $now;
                }
                if (empty($locked->approved_by_name)) {
                    $updates['approved_by_name'] = ! empty($context['approved_by_name'])
                        ? mb_substr(trim((string) $context['approved_by_name']), 0, 150)
                        : 'Receiving Subsystem (API Sync)';
                }
                if (! empty($context['approval_notes'])) {
                    $updates['approval_notes'] = mb_substr(trim((string) $context['approval_notes']), 0, 1000);
                }

                return [
                    'blocked'    => false,
                    'reason'     => '',
                    'updates'    => $updates,
                    'audit_note' => 'Marked Approved (Preparing); remains ineligible for physical receiving until issued; inventory unchanged.',
                ];

            case PharmacyOrderRequest::EXTERNAL_STATUS_ISSUED:
                if (! in_array($current, [
                    PharmacyOrderRequest::STATUS_SUBMITTED,
                    PharmacyOrderRequest::STATUS_UNDER_REVIEW,
                    PharmacyOrderRequest::STATUS_RECEIVED,
                    PharmacyOrderRequest::STATUS_APPROVED,
                    PharmacyOrderRequest::STATUS_ISSUED,
                ], true)) {
                    return [
                        'blocked'    => true,
                        'reason'     => "Cannot transition PMS status [{$current}] to Issued (To Receive).",
                        'updates'    => [],
                        'audit_note' => '',
                    ];
                }

                $updates = [
                    'status' => PharmacyOrderRequest::STATUS_ISSUED,
                ];
                if ($locked->approved_at === null) {
                    $updates['approved_at'] = $now;
                }
                if (empty($locked->approved_by_name)) {
                    $updates['approved_by_name'] = ! empty($context['approved_by_name'])
                        ? mb_substr(trim((string) $context['approved_by_name']), 0, 150)
                        : 'Receiving Subsystem (API Sync)';
                }

                return [
                    'blocked'    => false,
                    'reason'     => '',
                    'updates'    => $updates,
                    'audit_note' => 'Marked Issued (To Receive); now eligible for authorized physical delivery receiving; inventory unchanged until physical receipt confirmation.',
                ];

            case PharmacyOrderRequest::EXTERNAL_STATUS_ACKNOWLEDGED:
                // Receiver-side completion tracking ONLY.
                // NEVER auto-creates receiving records, inventory batches, stock movements, or forces PMS `Fulfilled`.
                if (in_array($current, [
                    PharmacyOrderRequest::STATUS_DRAFT,
                    PharmacyOrderRequest::STATUS_CANCELLED,
                    PharmacyOrderRequest::STATUS_REJECTED,
                ], true)) {
                    return [
                        'blocked'    => true,
                        'reason'     => "Cannot record receiver-side acknowledgment on [{$current}] PMS request.",
                        'updates'    => [],
                        'audit_note' => '',
                    ];
                }

                return [
                    'blocked'    => false,
                    'reason'     => '',
                    'updates'    => [
                        'external_acknowledged_at' => $locked->external_acknowledged_at ?: $now,
                    ],
                    'audit_note' => 'Recorded receiver-side completion tracking only. PMS fulfillment status, receiving records, and inventory remain unchanged.',
                ];

            case PharmacyOrderRequest::EXTERNAL_STATUS_REJECTED:
                if (! in_array($current, [
                    PharmacyOrderRequest::STATUS_SUBMITTED,
                    PharmacyOrderRequest::STATUS_UNDER_REVIEW,
                    PharmacyOrderRequest::STATUS_RECEIVED,
                    PharmacyOrderRequest::STATUS_APPROVED,
                    PharmacyOrderRequest::STATUS_REJECTED,
                ], true)) {
                    return [
                        'blocked'    => true,
                        'reason'     => "Cannot mark PMS request in status [{$current}] as Rejected.",
                        'updates'    => [],
                        'audit_note' => '',
                    ];
                }

                $reason = ! empty($context['rejection_reason'])
                    ? mb_substr(trim((string) $context['rejection_reason']), 0, 500)
                    : ($locked->cancellation_reason ?: 'Rejected by receiving subsystem (API sync).');

                return [
                    'blocked'    => false,
                    'reason'     => '',
                    'updates'    => [
                        'status'              => PharmacyOrderRequest::STATUS_REJECTED,
                        'cancelled_at'        => $locked->cancelled_at ?: $now,
                        'cancellation_reason' => $reason,
                    ],
                    'audit_note' => 'Marked Rejected per receiving subsystem status; inventory unchanged.',
                ];

            case PharmacyOrderRequest::EXTERNAL_STATUS_CANCELLED:
                // Respect existing PMS cancellation transition rules:
                // Partially Fulfilled and Fulfilled orders already have received stock and CANNOT be cancelled.
                if (
                    $current !== PharmacyOrderRequest::STATUS_CANCELLED
                    && ! $locked->canTransitionTo(PharmacyOrderRequest::STATUS_CANCELLED)
                ) {
                    return [
                        'blocked'    => true,
                        'reason'     => "PMS transition rules forbid cancelling an order currently in status [{$current}].",
                        'updates'    => [],
                        'audit_note' => '',
                    ];
                }

                $reason = ! empty($context['cancellation_reason'])
                    ? mb_substr(trim((string) $context['cancellation_reason']), 0, 500)
                    : ($locked->cancellation_reason ?: 'Cancelled by receiving subsystem (API sync).');

                return [
                    'blocked'    => false,
                    'reason'     => '',
                    'updates'    => [
                        'status'              => PharmacyOrderRequest::STATUS_CANCELLED,
                        'cancelled_at'        => $locked->cancelled_at ?: $now,
                        'cancellation_reason' => $reason,
                    ],
                    'audit_note' => 'Marked Cancelled per receiving subsystem status; inventory unchanged.',
                ];

            default:
                return [
                    'blocked'    => true,
                    'reason'     => "Unhandled API status [{$apiStatus}].",
                    'updates'    => [],
                    'audit_note' => '',
                ];
        }
    }
}
