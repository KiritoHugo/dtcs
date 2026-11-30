<?php

namespace App\Services\Lab;

use App\Models\ActivityLog;
use App\Models\LabRequest;
use App\Models\LabRequestItem;
use App\Models\LabSpecimen;
use App\Models\LabSpecimenInspection;
use App\Models\LabSpecimenStatusHistory;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SpecimenWorkflowService
{
    /**
     * Initialize Awaiting Specimen records when a new LabRequest is submitted.
     * Creates one specimen record per ordered test item so multi-specimen requests
     * are tracked independently and never become ready prematurely.
     */
    public function initializeSpecimensForRequest(LabRequest $labRequest, ?User $actor = null): void
    {
        $labRequest->loadMissing('items.labTest');

        foreach ($labRequest->items as $item) {
            $exists = LabSpecimen::where('lab_request_id', $labRequest->id)
                ->where('lab_request_item_id', $item->id)
                ->whereNull('replaced_specimen_id')
                ->exists();

            if ($exists) {
                continue;
            }

            $specimenType = $item->labTest?->specimen_type
                ?: $labRequest->specimen_type
                ?: 'Whole Blood';

            $specimen = LabSpecimen::create([
                'specimen_no'         => LabSpecimen::generateSpecimenNo(),
                'lab_request_id'      => $labRequest->id,
                'lab_request_item_id' => $item->id,
                'patient_id'          => $labRequest->patient_id,
                'specimen_type'       => $specimenType,
                'container_type'      => $item->labTest?->required_container,
                'status'              => LabSpecimen::STATUS_AWAITING,
                'acceptance_status'   => LabSpecimen::ACCEPTANCE_PENDING,
            ]);

            $this->recordStatusHistory(
                $specimen,
                null,
                LabSpecimen::STATUS_AWAITING,
                $actor?->id,
                "Awaiting specimen arrival for {$labRequest->request_no} ({$item->test_name})."
            );
        }
    }

    /**
     * Record physical arrival of a specimen at the laboratory.
     * Supports all collection sources (Patient-provided, Hospital-collected, External facility)
     * in ONE unified workflow. Physical receipt does NOT automatically accept the specimen.
     */
    public function receiveSpecimen(LabSpecimen $specimen, array $data, User $actor): LabSpecimen
    {
        if (! $specimen->canReceive()) {
            throw ValidationException::withMessages([
                'specimen' => "Specimen {$specimen->specimen_no} cannot be marked Received from status [{$specimen->status}].",
            ]);
        }

        return DB::transaction(function () use ($specimen, $data, $actor) {
            $fromStatus = $specimen->status;
            $receivedAt = now();

            $specimen->update([
                'specimen_type'     => $data['specimen_type'] ?? $specimen->specimen_type,
                'container_type'    => $data['container_type'] ?? $specimen->container_type,
                'collection_source' => $data['collection_source'],
                'collected_at'      => $data['collected_at'] ?? $specimen->collected_at,
                'collected_by_name' => $data['collected_by_name'] ?? null,
                'received_at'       => $receivedAt,
                'received_by'       => $actor->id,
                'status'            => LabSpecimen::STATUS_RECEIVED,
                'acceptance_status' => LabSpecimen::ACCEPTANCE_PENDING,
                'notes'             => $data['notes'] ?? $specimen->notes,
            ]);

            // Record initial arrival timestamp on request without prematurely setting In Progress
            $labRequest = $specimen->labRequest;
            if ($labRequest && $labRequest->received_at === null) {
                $labRequest->update(['received_at' => $receivedAt]);
            }

            $sourceLabel = $data['collection_source'];
            $this->recordStatusHistory(
                $specimen,
                $fromStatus,
                LabSpecimen::STATUS_RECEIVED,
                $actor->id,
                trim("Specimen physically received ({$sourceLabel}). " . ($data['notes'] ?? ''))
            );

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Lab Specimen Received',
                'module'        => 'Laboratory',
                'description'   => "Specimen [{$specimen->specimen_no}] for request [{$labRequest?->request_no}] physically received ({$sourceLabel}); inspection pending.",
                'loggable_type' => LabSpecimen::class,
                'loggable_id'   => $specimen->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $specimen->fresh();
        });
    }

    /**
     * Register a brand-new specimen arrival for a request (or test item) when no awaiting row exists yet.
     * Prevents duplicate active specimen registration for the same request item.
     */
    public function registerNewArrivalForRequest(LabRequest $labRequest, array $data, User $actor): LabSpecimen
    {
        $itemId = ! empty($data['lab_request_item_id']) ? (int) $data['lab_request_item_id'] : null;

        if ($itemId !== null) {
            $item = $labRequest->items()->where('id', $itemId)->first();
            if (! $item) {
                throw ValidationException::withMessages([
                    'lab_request_item_id' => 'Selected test item does not belong to the specified laboratory request.',
                ]);
            }

            // If an Awaiting Specimen row already exists for this item, receive it instead of duplicating
            $awaiting = LabSpecimen::where('lab_request_id', $labRequest->id)
                ->where('lab_request_item_id', $itemId)
                ->where('status', LabSpecimen::STATUS_AWAITING)
                ->first();

            if ($awaiting) {
                return $this->receiveSpecimen($awaiting, $data, $actor);
            }

            // Prevent duplicate active non-rejected specimen for the same item
            $duplicate = LabSpecimen::where('lab_request_id', $labRequest->id)
                ->where('lab_request_item_id', $itemId)
                ->where('status', '!=', LabSpecimen::STATUS_REJECTED)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'lab_request_item_id' => 'An active specimen is already registered for this laboratory test.',
                ]);
            }
        }

        return DB::transaction(function () use ($labRequest, $itemId, $data, $actor) {
            $item = $itemId ? $labRequest->items()->with('labTest')->find($itemId) : null;
            $specimenType = $data['specimen_type']
                ?? $item?->labTest?->specimen_type
                ?? $labRequest->specimen_type
                ?? 'Whole Blood';

            $receivedAt = now();

            $specimen = LabSpecimen::create([
                'specimen_no'         => LabSpecimen::generateSpecimenNo(),
                'lab_request_id'      => $labRequest->id,
                'lab_request_item_id' => $itemId,
                'patient_id'          => $labRequest->patient_id,
                'specimen_type'       => $specimenType,
                'container_type'      => $data['container_type'] ?? $item?->labTest?->required_container,
                'collection_source'   => $data['collection_source'],
                'collected_at'        => $data['collected_at'] ?? null,
                'collected_by_name'   => $data['collected_by_name'] ?? null,
                'received_at'         => $receivedAt,
                'received_by'         => $actor->id,
                'status'              => LabSpecimen::STATUS_RECEIVED,
                'acceptance_status'   => LabSpecimen::ACCEPTANCE_PENDING,
                'notes'               => $data['notes'] ?? null,
            ]);

            if ($labRequest->received_at === null) {
                $labRequest->update(['received_at' => $receivedAt]);
            }

            $this->recordStatusHistory(
                $specimen,
                null,
                LabSpecimen::STATUS_RECEIVED,
                $actor->id,
                trim("Specimen registered and received ({$data['collection_source']}). " . ($data['notes'] ?? ''))
            );

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Lab Specimen Received',
                'module'        => 'Laboratory',
                'description'   => "Specimen [{$specimen->specimen_no}] registered and received for request [{$labRequest->request_no}].",
                'loggable_type' => LabSpecimen::class,
                'loggable_id'   => $specimen->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $specimen;
        });
    }

    /**
     * Record a structured pre-analytical inspection checklist for a received specimen.
     */
    public function inspectSpecimen(LabSpecimen $specimen, array $data, User $actor): LabSpecimen
    {
        if (! $specimen->canInspect()) {
            throw ValidationException::withMessages([
                'specimen' => "Specimen {$specimen->specimen_no} must be Received or Under Inspection to record inspection.",
            ]);
        }

        return DB::transaction(function () use ($specimen, $data, $actor) {
            $decision = $data['decision'] ?? LabSpecimen::ACCEPTANCE_PENDING;

            $inspection = LabSpecimenInspection::create([
                'lab_specimen_id'           => $specimen->id,
                'inspected_by'              => $actor->id,
                'patient_identity_verified' => (bool) ($data['patient_identity_verified'] ?? false),
                'specimen_type_verified'    => (bool) ($data['specimen_type_verified'] ?? false),
                'labeling_verified'         => (bool) ($data['labeling_verified'] ?? false),
                'container_suitable'        => (bool) ($data['container_suitable'] ?? false),
                'quantity_sufficient'       => (bool) ($data['quantity_sufficient'] ?? false),
                'condition_acceptable'      => (bool) ($data['condition_acceptable'] ?? false),
                'issues_noted'              => $data['issues_noted'] ?? null,
                'decision'                  => $decision,
                'inspected_at'              => now(),
            ]);

            if ($specimen->status === LabSpecimen::STATUS_RECEIVED) {
                $specimen->update(['status' => LabSpecimen::STATUS_UNDER_INSPECTION]);
                $this->recordStatusHistory(
                    $specimen,
                    LabSpecimen::STATUS_RECEIVED,
                    LabSpecimen::STATUS_UNDER_INSPECTION,
                    $actor->id,
                    $data['issues_noted'] ?: 'Specimen placed under pre-analytical inspection.'
                );
            }

            if ($decision === LabSpecimen::ACCEPTANCE_ACCEPTED) {
                if (! $inspection->allChecksPassed()) {
                    throw ValidationException::withMessages([
                        'decision' => 'All 6 specimen inspection checks must be verified before accepting the specimen.',
                    ]);
                }

                return $this->acceptSpecimen($specimen->fresh(), $actor, $data['issues_noted'] ?? null);
            }

            if ($decision === LabSpecimen::ACCEPTANCE_REJECTED) {
                $reason = trim((string) ($data['rejection_reason'] ?? $data['issues_noted'] ?? ''));
                if ($reason === '') {
                    throw ValidationException::withMessages([
                        'rejection_reason' => 'A rejection reason is required when rejecting a specimen.',
                    ]);
                }

                return $this->rejectSpecimen($specimen->fresh(), $actor, $reason);
            }

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Lab Specimen Inspected',
                'module'        => 'Laboratory',
                'description'   => "Inspection recorded for specimen [{$specimen->specimen_no}] (Decision: Pending).",
                'loggable_type' => LabSpecimen::class,
                'loggable_id'   => $specimen->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $specimen->fresh();
        });
    }

    /**
     * Accept a specimen for laboratory processing.
     */
    public function acceptSpecimen(LabSpecimen $specimen, User $actor, ?string $notes = null): LabSpecimen
    {
        if (! $specimen->canAcceptOrReject()) {
            throw ValidationException::withMessages([
                'specimen' => "Specimen {$specimen->specimen_no} cannot be accepted from status [{$specimen->status}].",
            ]);
        }

        return DB::transaction(function () use ($specimen, $actor, $notes) {
            $fromStatus = $specimen->status;

            $specimen->update([
                'status'            => LabSpecimen::STATUS_ACCEPTED,
                'acceptance_status' => LabSpecimen::ACCEPTANCE_ACCEPTED,
                'accepted_by'       => $actor->id,
                'accepted_at'       => now(),
                'rejection_reason'  => null,
            ]);

            // Enable associated test item for processing
            if ($specimen->requestItem && $specimen->requestItem->status === 'Pending') {
                $specimen->requestItem->update(['status' => 'In Progress']);
            }

            // Transition parent request to In Progress ONLY when ALL required active specimens are accepted
            $labRequest = $specimen->labRequest?->fresh(['specimens', 'items']);
            if ($labRequest && $labRequest->isReadyForProcessing() && $labRequest->status === 'Pending') {
                $labRequest->update([
                    'status'      => 'In Progress',
                    'received_at' => $labRequest->received_at ?? now(),
                ]);
                $labRequest->items()->where('status', 'Pending')->update(['status' => 'In Progress']);
            }

            $this->recordStatusHistory(
                $specimen,
                $fromStatus,
                LabSpecimen::STATUS_ACCEPTED,
                $actor->id,
                $notes ?: 'Specimen passed inspection and accepted for testing.'
            );

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Lab Specimen Accepted',
                'module'        => 'Laboratory',
                'description'   => "Specimen [{$specimen->specimen_no}] accepted for request [{$labRequest?->request_no}].",
                'loggable_type' => LabSpecimen::class,
                'loggable_id'   => $specimen->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $specimen->fresh();
        });
    }

    /**
     * Reject a specimen with a mandatory reason. Preserves the original request & specimen history
     * so a recollection/replacement specimen can be linked without losing the audit trail.
     */
    public function rejectSpecimen(LabSpecimen $specimen, User $actor, string $reason): LabSpecimen
    {
        if (! $specimen->canAcceptOrReject()) {
            throw ValidationException::withMessages([
                'specimen' => "Specimen {$specimen->specimen_no} cannot be rejected from status [{$specimen->status}].",
            ]);
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Rejection reason is required.',
            ]);
        }

        return DB::transaction(function () use ($specimen, $actor, $reason) {
            $fromStatus = $specimen->status;

            $specimen->update([
                'status'            => LabSpecimen::STATUS_REJECTED,
                'acceptance_status' => LabSpecimen::ACCEPTANCE_REJECTED,
                'rejected_by'       => $actor->id,
                'rejected_at'       => now(),
                'rejection_reason'  => $reason,
            ]);

            $this->recordStatusHistory(
                $specimen,
                $fromStatus,
                LabSpecimen::STATUS_REJECTED,
                $actor->id,
                "Specimen rejected. Reason: {$reason}"
            );

            $labRequest = $specimen->labRequest;
            if ($labRequest && $labRequest->doctor_id) {
                NotificationService::notifyUser(
                    $labRequest->doctor_id,
                    'lab_specimen_rejected',
                    'Laboratory Specimen Rejected',
                    "Specimen {$specimen->specimen_no} for {$labRequest->request_no} was rejected: {$reason}. Recollection required.",
                    'lis',
                    route('lab.requests.show', $labRequest),
                    'urgent'
                );
            }

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Lab Specimen Rejected',
                'module'        => 'Laboratory',
                'severity'      => ActivityLog::SEVERITY_WARNING,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => "Specimen [{$specimen->specimen_no}] rejected for request [{$labRequest?->request_no}]. Reason: {$reason}",
                'loggable_type' => LabSpecimen::class,
                'loggable_id'   => $specimen->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $specimen->fresh();
        });
    }

    /**
     * Associate a replacement/recollected specimen with the same laboratory request
     * while preserving the rejected original specimen and its full audit history.
     */
    public function registerReplacement(LabSpecimen $rejectedSpecimen, array $data, User $actor): LabSpecimen
    {
        if (! $rejectedSpecimen->canRecollect()) {
            throw ValidationException::withMessages([
                'specimen' => 'A replacement specimen can only be registered for a Rejected specimen.',
            ]);
        }

        // Prevent duplicate non-rejected replacement for the same rejected specimen
        $alreadyReplaced = LabSpecimen::where('replaced_specimen_id', $rejectedSpecimen->id)
            ->where('status', '!=', LabSpecimen::STATUS_REJECTED)
            ->exists();

        if ($alreadyReplaced) {
            throw ValidationException::withMessages([
                'specimen' => "Specimen {$rejectedSpecimen->specimen_no} already has an active replacement specimen.",
            ]);
        }

        return DB::transaction(function () use ($rejectedSpecimen, $data, $actor) {
            $markReceived = ! empty($data['collection_source']);
            $status       = $markReceived ? LabSpecimen::STATUS_RECEIVED : LabSpecimen::STATUS_AWAITING;

            $replacement = LabSpecimen::create([
                'specimen_no'          => LabSpecimen::generateSpecimenNo(),
                'lab_request_id'       => $rejectedSpecimen->lab_request_id,
                'lab_request_item_id'  => $rejectedSpecimen->lab_request_item_id,
                'patient_id'           => $rejectedSpecimen->patient_id,
                'specimen_type'        => $data['specimen_type'] ?? $rejectedSpecimen->specimen_type,
                'container_type'       => $data['container_type'] ?? $rejectedSpecimen->container_type,
                'collection_source'    => $markReceived ? $data['collection_source'] : null,
                'collected_at'         => $data['collected_at'] ?? null,
                'collected_by_name'    => $data['collected_by_name'] ?? null,
                'received_at'          => $markReceived ? now() : null,
                'received_by'          => $markReceived ? $actor->id : null,
                'status'               => $status,
                'acceptance_status'    => LabSpecimen::ACCEPTANCE_PENDING,
                'replaced_specimen_id' => $rejectedSpecimen->id,
                'notes'                => $data['notes'] ?? "Replacement specimen for rejected {$rejectedSpecimen->specimen_no}.",
            ]);

            $this->recordStatusHistory(
                $replacement,
                null,
                $status,
                $actor->id,
                "Replacement specimen created for rejected specimen {$rejectedSpecimen->specimen_no}."
            );

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Lab Specimen Recollection Registered',
                'module'        => 'Laboratory',
                'description'   => "Replacement specimen [{$replacement->specimen_no}] linked to rejected specimen [{$rejectedSpecimen->specimen_no}] on request [{$rejectedSpecimen->labRequest?->request_no}].",
                'loggable_type' => LabSpecimen::class,
                'loggable_id'   => $replacement->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $replacement;
        });
    }

    /**
     * Transition an Accepted specimen into Processing.
     */
    public function startProcessing(LabSpecimen $specimen, User $actor, ?string $notes = null): LabSpecimen
    {
        if (! $specimen->canStartProcessing()) {
            throw ValidationException::withMessages([
                'specimen' => "Specimen {$specimen->specimen_no} must be Accepted before laboratory processing can begin.",
            ]);
        }

        return DB::transaction(function () use ($specimen, $actor, $notes) {
            $fromStatus = $specimen->status;

            $specimen->update([
                'status'                => LabSpecimen::STATUS_PROCESSING,
                'processing_started_by' => $actor->id,
                'processing_started_at' => now(),
            ]);

            if ($specimen->requestItem && $specimen->requestItem->status === 'Pending') {
                $specimen->requestItem->update(['status' => 'In Progress']);
            }

            $this->recordStatusHistory(
                $specimen,
                $fromStatus,
                LabSpecimen::STATUS_PROCESSING,
                $actor->id,
                $notes ?: 'Specimen entered active laboratory analysis.'
            );

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Lab Specimen Processing Started',
                'module'        => 'Laboratory',
                'description'   => "Processing started for specimen [{$specimen->specimen_no}].",
                'loggable_type' => LabSpecimen::class,
                'loggable_id'   => $specimen->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $specimen->fresh();
        });
    }

    /**
     * Mark accepted/processing specimen(s) for a test item as Completed when result is released.
     */
    public function markCompletedForItem(LabRequestItem $item, ?User $actor = null): void
    {
        $specimens = LabSpecimen::where('lab_request_id', $item->lab_request_id)
            ->where(function ($q) use ($item) {
                $q->where('lab_request_item_id', $item->id)
                  ->orWhereNull('lab_request_item_id');
            })
            ->where('acceptance_status', LabSpecimen::ACCEPTANCE_ACCEPTED)
            ->whereIn('status', [LabSpecimen::STATUS_ACCEPTED, LabSpecimen::STATUS_PROCESSING])
            ->get();

        foreach ($specimens as $specimen) {
            // For request-level specimens (null item_id), only mark Completed when all items have released results
            if ($specimen->lab_request_item_id === null) {
                $allReleased = $item->labRequest->items()
                    ->whereDoesntHave('result', fn ($q) => $q->where('status', 'Released'))
                    ->doesntExist();
                if (! $allReleased) {
                    continue;
                }
            }

            $fromStatus = $specimen->status;
            $specimen->update([
                'status'       => LabSpecimen::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            $this->recordStatusHistory(
                $specimen,
                $fromStatus,
                LabSpecimen::STATUS_COMPLETED,
                $actor?->id,
                "Specimen lifecycle completed upon result release for {$item->test_name}."
            );
        }
    }

    protected function recordStatusHistory(
        LabSpecimen $specimen,
        ?string $fromStatus,
        string $toStatus,
        ?int $userId,
        ?string $notes = null
    ): void {
        LabSpecimenStatusHistory::create([
            'lab_specimen_id' => $specimen->id,
            'from_status'     => $fromStatus,
            'to_status'       => $toStatus,
            'changed_by'      => $userId,
            'notes'           => $notes,
            'changed_at'      => now(),
        ]);
    }
}
