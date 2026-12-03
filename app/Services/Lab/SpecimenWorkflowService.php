<?php

namespace App\Services\Lab;

use App\Models\ActivityLog;
use App\Models\LabRequest;
use App\Models\LabRequestItem;
use App\Models\LabSpecimen;
use App\Models\LabSpecimenInspection;
use App\Models\LabSpecimenStatusHistory;
use App\Models\SpecimenRequestedTest;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SpecimenWorkflowService
{
    /**
     * Initialize unique Specimen IDs / Barcodes when a Laboratory Request is submitted.
     *
     * Rules:
     * - Reads specimen & container requirements from the Test Catalog (`lab_tests`).
     * - Groups requested tests into ONE shared specimen ONLY when `LabTest::getSpecimenCompatibilityKey()`
     *   matches (same specimen type, container, fasting requirement, handling instructions, and sharing enabled).
     * - Creates SEPARATE specimens & barcodes for incompatible containers, specimen types, or dedicated tests.
     * - Links every specimen to its requested tests via `specimen_requested_test` (`is_current = true`, `active_flag = 1`).
     *
     * @return Collection<int, LabSpecimen>
     */
    public function initializeSpecimensForRequest(LabRequest $labRequest, ?User $actor = null): Collection
    {
        return DB::transaction(function () use ($labRequest, $actor) {
            $labRequest->load('items.labTest');

            // Filter to items that do not yet have a current active specimen assignment
            $unassignedItems = $labRequest->items->filter(function (LabRequestItem $item) {
                return ! SpecimenRequestedTest::where('requested_test_id', $item->id)
                    ->where('is_current', true)
                    ->exists();
            })->values();

            if ($unassignedItems->isEmpty()) {
                return $labRequest->specimens()->get();
            }

            $reqFallbackType = trim((string) ($labRequest->specimen_type ?? ''));
            if (
                $reqFallbackType === ''
                || strcasecmp($reqFallbackType, 'Multiple Specimens') === 0
                || strcasecmp($reqFallbackType, 'Not specified') === 0
                || str_contains($reqFallbackType, ',')
            ) {
                $reqFallbackType = null;
            }

            $groups = $this->groupItemsBySpecimenCompatibility($unassignedItems, $reqFallbackType);
            $createdSpecimens = collect();
            $distinctTypes = [];

            foreach ($groups as $groupItems) {
                /** @var LabRequestItem $primaryItem */
                $primaryItem   = $groupItems->first();
                $primaryTest   = $primaryItem->labTest;
                $catalogType   = trim((string) ($primaryTest?->specimen_type ?? ''));
                $specimenType  = ($catalogType !== '' && strcasecmp($catalogType, 'Multiple Specimens') !== 0)
                    ? $catalogType
                    : ($reqFallbackType ?: 'Not specified');
                $containerType = $primaryTest?->required_container ?: null;

                if ($specimenType !== 'Not specified') {
                    $distinctTypes[] = $specimenType;
                }

                $specimen = LabSpecimen::create([
                    'specimen_no'         => LabSpecimen::generateSpecimenNo(),
                    'lab_request_id'      => $labRequest->id,
                    'lab_request_item_id' => $groupItems->count() === 1 ? $primaryItem->id : null,
                    'patient_id'          => $labRequest->patient_id,
                    'specimen_type'       => $specimenType,
                    'container_type'      => $containerType,
                    'status'              => LabSpecimen::STATUS_AWAITING,
                    'acceptance_status'   => LabSpecimen::ACCEPTANCE_PENDING,
                ]);

                $testNames = [];
                foreach ($groupItems as $item) {
                    $this->assignSpecimenToRequestedTest($specimen, $item, $actor?->id);
                    $testNames[] = $item->test_name;
                }

                $this->recordStatusHistory(
                    $specimen,
                    null,
                    LabSpecimen::STATUS_AWAITING,
                    $actor?->id,
                    sprintf(
                        'Specimen ID generated at request submission for %s (%s).',
                        $labRequest->request_no,
                        implode(', ', $testNames)
                    )
                );

                $createdSpecimens->push($specimen);
            }

            // Populate request-level specimen_type summary automatically when blank
            $uniqueTypes = array_values(array_unique(array_filter($distinctTypes)));
            if (blank($labRequest->specimen_type) && ! empty($uniqueTypes)) {
                $labRequest->update([
                    'specimen_type' => count($uniqueTypes) === 1
                        ? $uniqueTypes[0]
                        : implode(', ', array_slice($uniqueTypes, 0, 3)) . (count($uniqueTypes) > 3 ? ' +' . (count($uniqueTypes) - 3) . ' more' : ''),
                ]);
            }

            return $createdSpecimens;
        });
    }

    /**
     * Group a collection of LabRequestItems by Test Catalog specimen compatibility.
     * Incompatible containers, specimen types, fasting/handling requirements, or non-shareable tests
     * are strictly placed into separate groups.
     *
     * @param  Collection<int, LabRequestItem>  $items
     * @return array<int, Collection<int, LabRequestItem>>
     */
    public function groupItemsBySpecimenCompatibility(Collection $items, ?string $fallbackSpecimenType = null): array
    {
        $keyedGroups    = [];
        $dedicatedGroups = [];

        foreach ($items as $item) {
            $key = $item->labTest?->getSpecimenCompatibilityKey($fallbackSpecimenType);
            if ($key === null) {
                $dedicatedGroups[] = collect([$item]);
            } else {
                if (! isset($keyedGroups[$key])) {
                    $keyedGroups[$key] = collect();
                }
                $keyedGroups[$key]->push($item);
            }
        }

        return array_merge(array_values($keyedGroups), $dedicatedGroups);
    }

    /**
     * Look up a specimen by its official Specimen ID (`specimen_no`) with optional request/patient mismatch guards.
     */
    public function lookupBySpecimenId(
        string $specimenId,
        ?int $expectedRequestId = null,
        ?int $expectedPatientId = null
    ): LabSpecimen {
        $clean = strtoupper(trim($specimenId));
        if ($clean === '') {
            throw ValidationException::withMessages([
                'specimen_id' => 'Please enter a Specimen ID (e.g., SPEC-2026-00001).',
            ]);
        }

        $specimen = LabSpecimen::with([
            'patient',
            'labRequest.doctor',
            'labRequest.patient',
            'labRequest.specimens.currentRequestedTests.labTest',
            'labRequest.specimens.requestItem.labTest',
            'labRequest.specimens.replacedSpecimen',
            'labRequest.specimens.replacements',
            'currentRequestedTests.labTest',
            'requestedTests.labTest',
            'requestItem.labTest',
            'latestInspection',
            'inspections.inspector',
            'replacedSpecimen',
            'replacements',
        ])->where('specimen_no', $clean)->first();

        if (! $specimen) {
            throw ValidationException::withMessages([
                'specimen_id' => "Specimen ID [{$clean}] was not found. Verify the Specimen ID and try again.",
            ]);
        }

        if ($expectedRequestId !== null && (int) $specimen->lab_request_id !== $expectedRequestId) {
            throw ValidationException::withMessages([
                'specimen_id' => sprintf(
                    'Request mismatch: Specimen %s belongs to request %s (%s), not the selected laboratory request.',
                    $specimen->specimen_no,
                    $specimen->labRequest?->request_no ?? 'Unknown',
                    $specimen->patient?->full_name ?? 'Unknown Patient'
                ),
            ]);
        }

        if ($expectedPatientId !== null && (int) $specimen->patient_id !== $expectedPatientId) {
            throw ValidationException::withMessages([
                'specimen_id' => sprintf(
                    'Patient mismatch: Specimen %s belongs to %s (%s), not the expected patient.',
                    $specimen->specimen_no,
                    $specimen->patient?->full_name ?? 'Unknown Patient',
                    $specimen->patient?->patient_no ?? 'N/A'
                ),
            ]);
        }

        return $specimen;
    }

    /**
     * Proceed directly to laboratory testing for an eligible specimen from Lab Requests.
     *
     * Rules:
     * - Validates the specimen, its laboratory request, and patient association server-side.
     * - Blocks rejected, superseded, already-processing, completed, or catalog-mismatched specimens.
     * - Records authenticated staff member and server-generated timestamp.
     * - Does NOT fabricate receipt or inspection/acceptance records when proceeding directly to testing.
     * - Enables ONLY the requested tests assigned to this specimen, preserving independent multi-specimen processing.
     */
    public function proceedDirectlyToTesting(LabSpecimen $specimen, User $actor, array $data = []): LabSpecimen
    {
        $expectedRequestId = ! empty($data['expected_lab_request_id']) ? (int) $data['expected_lab_request_id'] : null;
        $expectedPatientId = ! empty($data['expected_patient_id']) ? (int) $data['expected_patient_id'] : null;

        if ($expectedRequestId !== null && (int) $specimen->lab_request_id !== $expectedRequestId) {
            throw ValidationException::withMessages([
                'specimen' => "Request mismatch: Specimen {$specimen->specimen_no} does not belong to the selected laboratory request.",
            ]);
        }

        if ($expectedPatientId !== null && (int) $specimen->patient_id !== $expectedPatientId) {
            throw ValidationException::withMessages([
                'specimen' => "Patient mismatch: Specimen {$specimen->specimen_no} does not belong to the expected patient.",
            ]);
        }

        return DB::transaction(function () use ($specimen, $actor, $data) {
            $locked = LabSpecimen::with([
                'labRequest',
                'currentRequestedTests.labTest',
                'requestedTests.labTest',
                'requestItem.labTest',
                'replacements',
                'testAssignments',
                'currentTestAssignments',
            ])->whereKey($specimen->id)->lockForUpdate()->firstOrFail();

            $labRequest = $locked->labRequest;
            if (! $labRequest || in_array($labRequest->status, ['Cancelled', 'Completed'], true)) {
                throw ValidationException::withMessages([
                    'specimen' => "Specimen {$locked->specimen_no} cannot proceed to testing because its laboratory request is unavailable or closed.",
                ]);
            }

            if ($locked->status === LabSpecimen::STATUS_REJECTED || $locked->acceptance_status === LabSpecimen::ACCEPTANCE_REJECTED) {
                $replacement = $locked->replacements->sortByDesc('id')->first();
                $hint = $replacement ? " Use replacement Specimen ID [{$replacement->specimen_no}]." : '';
                throw ValidationException::withMessages([
                    'specimen' => "Specimen {$locked->specimen_no} was rejected and cannot proceed to testing.{$hint}",
                ]);
            }

            if ($locked->isSuperseded()) {
                $replacement = $locked->replacements->sortByDesc('id')->first();
                $hint = $replacement ? " Use replacement Specimen ID [{$replacement->specimen_no}]." : '';
                throw ValidationException::withMessages([
                    'specimen' => "Specimen {$locked->specimen_no} has been superseded and cannot proceed to testing.{$hint}",
                ]);
            }

            if (! $locked->canProceedDirectlyToTesting()) {
                throw ValidationException::withMessages([
                    'specimen' => "Specimen {$locked->specimen_no} is already {$locked->status} and cannot be started for testing again.",
                ]);
            }

            // Server-side safety check: verify specimen_type matches assigned Test Catalog requirements
            $specimenTypeNorm = strtolower(trim((string) $locked->specimen_type));
            foreach ($locked->effectiveRequestedTests() as $assignedItem) {
                $requiredType = trim((string) ($assignedItem->labTest?->specimen_type ?? ''));
                if ($requiredType !== '' && $specimenTypeNorm !== '' && strtolower($requiredType) !== $specimenTypeNorm) {
                    throw ValidationException::withMessages([
                        'specimen' => sprintf(
                            'Specimen type mismatch: Specimen %s is [%s], which does not match [%s] required for %s.',
                            $locked->specimen_no,
                            $locked->specimen_type,
                            $requiredType,
                            $assignedItem->labTest?->name ?? 'the requested test'
                        ),
                    ]);
                }
            }

            $fromStatus = $locked->status;
            $now        = now();
            $note       = trim((string) ($data['notes'] ?? ''));

            // Transition directly to Processing — do NOT fabricate receipt or inspection/acceptance timestamps
            $locked->update([
                'status'                => LabSpecimen::STATUS_PROCESSING,
                'processing_started_by' => $actor->id,
                'processing_started_at' => $now,
            ]);

            $assignedItemIds = $locked->currentTestAssignments()->pluck('requested_test_id')->all();
            if (empty($assignedItemIds) && $locked->lab_request_item_id) {
                $assignedItemIds = [$locked->lab_request_item_id];
            }

            if (! empty($assignedItemIds)) {
                LabRequestItem::whereIn('id', $assignedItemIds)
                    ->whereIn('status', ['Pending', 'Awaiting Specimen', 'Ready for Testing', 'In Progress'])
                    ->update(['status' => 'Processing']);
            }

            if ($labRequest->status === 'Pending') {
                $labRequest->update(['status' => 'In Progress']);
            }

            $this->recordStatusHistory(
                $locked,
                $fromStatus,
                LabSpecimen::STATUS_PROCESSING,
                $actor->id,
                trim('Proceeded directly to laboratory testing. ' . $note)
            );

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Lab Specimen Processing Started',
                'module'        => 'Laboratory',
                'description'   => "Specimen [{$locked->specimen_no}] proceeded directly to testing for request [{$labRequest->request_no}].",
                'loggable_type' => LabSpecimen::class,
                'loggable_id'   => $locked->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => $now,
            ]);

            return $locked->fresh(['labRequest', 'currentRequestedTests.labTest']);
        });
    }

    /**
     * Record physical arrival of a specimen at the laboratory using its existing Specimen ID.
     * Supports all collection sources (Patient-provided, Hospital-collected, External facility)
     * in ONE unified workflow. Physical receipt alone does NOT auto-accept unless explicitly confirmed.
     */
    public function receiveSpecimen(LabSpecimen $specimen, array $data, User $actor): LabSpecimen
    {
        if (! $specimen->canReceive()) {
            throw ValidationException::withMessages([
                'specimen' => "Specimen {$specimen->specimen_no} cannot be marked Received from status [{$specimen->status}].",
            ]);
        }

        return DB::transaction(function () use ($specimen, $data, $actor) {
            $locked = LabSpecimen::whereKey($specimen->id)->lockForUpdate()->firstOrFail();
            if (! $locked->canReceive()) {
                throw ValidationException::withMessages([
                    'specimen' => "Specimen {$locked->specimen_no} has already been received (status: {$locked->status}).",
                ]);
            }

            $fromStatus = $locked->status;
            $receivedAt = now();

            $locked->update([
                'specimen_type'     => $data['specimen_type'] ?? $locked->specimen_type,
                'container_type'    => $data['container_type'] ?? $locked->container_type,
                'collection_source' => $data['collection_source'],
                'collected_at'      => $data['collected_at'] ?? $locked->collected_at,
                'collected_by_name' => $data['collected_by_name'] ?? null,
                'received_at'       => $receivedAt,
                'received_by'       => $actor->id,
                'status'            => LabSpecimen::STATUS_RECEIVED,
                'acceptance_status' => LabSpecimen::ACCEPTANCE_PENDING,
                'notes'             => $data['notes'] ?? $locked->notes,
            ]);

            $labRequest = $locked->labRequest;
            if ($labRequest && $labRequest->received_at === null) {
                $labRequest->update(['received_at' => $receivedAt]);
            }

            $sourceLabel = $data['collection_source'];
            $this->recordStatusHistory(
                $locked,
                $fromStatus,
                LabSpecimen::STATUS_RECEIVED,
                $actor->id,
                trim("Specimen physically received ({$sourceLabel}). " . ($data['notes'] ?? ''))
            );

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Lab Specimen Received',
                'module'        => 'Laboratory',
                'description'   => "Specimen [{$locked->specimen_no}] for request [{$labRequest?->request_no}] physically received ({$sourceLabel}).",
                'loggable_type' => LabSpecimen::class,
                'loggable_id'   => $locked->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Register a physical specimen arrival for a request (or test item).
     * Always receives an existing Awaiting Specimen row when present rather than creating duplicate barcodes.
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

            // Check pivot current assignment first so we reuse the barcode generated at request submission!
            $currentAssigned = $item->currentSpecimen();
            if ($currentAssigned) {
                if ($currentAssigned->canReceive()) {
                    return $this->receiveSpecimen($currentAssigned, $data, $actor);
                }
                if ($currentAssigned->status !== LabSpecimen::STATUS_REJECTED) {
                    throw ValidationException::withMessages([
                        'lab_request_item_id' => "An active specimen ({$currentAssigned->specimen_no}) is already received/registered for this laboratory test.",
                    ]);
                }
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

            if ($item) {
                $this->assignSpecimenToRequestedTest($specimen, $item, $actor->id);
            }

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
     * Accept a specimen (Ready for Testing) and enable ALL requested tests currently assigned to it
     * without prematurely unlocking unrelated tests whose specimens are still awaiting receipt.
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

            // Enable all requested tests currently assigned to this specimen (shared or single)
            $assignedItemIds = $specimen->currentTestAssignments()->pluck('requested_test_id')->all();
            if (empty($assignedItemIds) && $specimen->lab_request_item_id) {
                $assignedItemIds = [$specimen->lab_request_item_id];
            }

            if (! empty($assignedItemIds)) {
                LabRequestItem::whereIn('id', $assignedItemIds)
                    ->whereIn('status', ['Pending', 'Awaiting Specimen'])
                    ->update(['status' => 'In Progress']);
            }

            $labRequest = $specimen->labRequest?->fresh(['specimens', 'items']);
            if ($labRequest) {
                $labRequest->syncOverallStatus();
            }

            $this->recordStatusHistory(
                $specimen,
                $fromStatus,
                LabSpecimen::STATUS_ACCEPTED,
                $actor->id,
                $notes ?: 'Specimen confirmed suitable and ready for testing.'
            );

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Lab Specimen Accepted',
                'module'        => 'Laboratory',
                'description'   => "Specimen [{$specimen->specimen_no}] accepted (Ready for Testing) for request [{$labRequest?->request_no}].",
                'loggable_type' => LabSpecimen::class,
                'loggable_id'   => $specimen->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $specimen->fresh();
        });
    }

    /**
     * Reject an unsuitable specimen transactionally:
     * 1. Requires a documented rejection reason.
     * 2. Preserves the original rejected specimen record & its original Specimen ID / Barcode forever.
     * 3. Marks all current `specimen_requested_test` assignments on the rejected specimen as non-current (`is_current = false`, `active_flag = null`).
     * 4. Returns ONLY the affected requested tests to `Awaiting Specimen` (preserving any existing results & leaving unrelated tests untouched).
     * 5. Generates replacement specimen(s) with NEW unique Specimen IDs / Barcodes grouped by Test Catalog compatibility,
     *    assigning them as `is_current = true` (`active_flag = 1`) in `Awaiting Specimen` status so they MUST be received before testing resumes.
     */
    public function rejectSpecimen(LabSpecimen $specimen, User $actor, string $reason): LabSpecimen
    {
        if (! $specimen->canReject()) {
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
            $locked = LabSpecimen::whereKey($specimen->id)->lockForUpdate()->firstOrFail();
            if (! $locked->canReject()) {
                throw ValidationException::withMessages([
                    'specimen' => "Specimen {$locked->specimen_no} cannot be rejected from status [{$locked->status}].",
                ]);
            }

            $fromStatus = $locked->status;
            $now        = now();

            // 1. Mark original specimen Rejected (preserving original specimen_no and record)
            $locked->update([
                'status'            => LabSpecimen::STATUS_REJECTED,
                'acceptance_status' => LabSpecimen::ACCEPTANCE_REJECTED,
                'rejected_by'       => $actor->id,
                'rejected_at'       => $now,
                'rejection_reason'  => $reason,
            ]);

            $this->recordStatusHistory(
                $locked,
                $fromStatus,
                LabSpecimen::STATUS_REJECTED,
                $actor->id,
                "Specimen rejected / unsuitable. Reason: {$reason}"
            );

            // 2. Identify all currently assigned requested tests and mark those pivot assignments historical
            $currentAssignments = SpecimenRequestedTest::where('specimen_id', $locked->id)
                ->where('is_current', true)
                ->lockForUpdate()
                ->get();

            $affectedItemIds = $currentAssignments->pluck('requested_test_id')->all();
            if (empty($affectedItemIds) && $locked->lab_request_item_id) {
                $affectedItemIds = [$locked->lab_request_item_id];
            }

            if ($currentAssignments->isNotEmpty()) {
                SpecimenRequestedTest::whereIn('id', $currentAssignments->pluck('id')->all())
                    ->update([
                        'is_current'         => false,
                        'active_flag'        => null,
                        'replaced_at'        => $now,
                        'replacement_reason' => $reason,
                        'updated_at'         => $now,
                    ]);
            }

            $affectedItems = ! empty($affectedItemIds)
                ? LabRequestItem::with(['labTest', 'result'])->whereIn('id', $affectedItemIds)->get()
                : collect();

            // 3. Return ONLY affected tests (that are not already Released) to Awaiting Specimen; never delete/overwrite results
            $itemsNeedingRecollection = collect();
            foreach ($affectedItems as $item) {
                if ($item->result && $item->result->status === 'Released') {
                    continue;
                }

                if ($item->result) {
                    ActivityLog::create([
                        'user_id'       => $actor->id,
                        'action'        => 'Preliminary Lab Result Affected by Specimen Rejection',
                        'module'        => 'Laboratory',
                        'severity'      => ActivityLog::SEVERITY_WARNING,
                        'result'        => ActivityLog::RESULT_SUCCESS,
                        'description'   => "Preliminary result #{$item->result->id} ({$item->test_name}) preserved for authorized review after specimen [{$locked->specimen_no}] was rejected.",
                        'loggable_type' => LabSpecimen::class,
                        'loggable_id'   => $locked->id,
                        'ip_address'    => request()->ip(),
                        'logged_at'     => $now,
                    ]);
                }

                $item->update(['status' => 'Awaiting Specimen']);
                $itemsNeedingRecollection->push($item);
            }

            // 4. Generate replacement specimen(s) with NEW unique barcodes grouped by compatibility
            $replacementBarcodes = [];
            if ($itemsNeedingRecollection->isNotEmpty()) {
                $groups = $this->groupItemsBySpecimenCompatibility($itemsNeedingRecollection, $locked->specimen_type);

                foreach ($groups as $groupItems) {
                    /** @var LabRequestItem $firstItem */
                    $firstItem = $groupItems->first();
                    $replacement = LabSpecimen::create([
                        'specimen_no'          => LabSpecimen::generateSpecimenNo(),
                        'lab_request_id'       => $locked->lab_request_id,
                        'lab_request_item_id'  => $groupItems->count() === 1 ? $firstItem->id : null,
                        'patient_id'           => $locked->patient_id,
                        'specimen_type'        => $firstItem->labTest?->specimen_type ?: $locked->specimen_type,
                        'container_type'       => $firstItem->labTest?->required_container ?: $locked->container_type,
                        'status'               => LabSpecimen::STATUS_AWAITING,
                        'acceptance_status'    => LabSpecimen::ACCEPTANCE_PENDING,
                        'replaced_specimen_id' => $locked->id,
                        'notes'                => "Auto-generated replacement specimen for rejected {$locked->specimen_no} ({$reason}).",
                    ]);

                    foreach ($groupItems as $item) {
                        $this->assignSpecimenToRequestedTest($replacement, $item, $actor->id);
                    }

                    $this->recordStatusHistory(
                        $replacement,
                        null,
                        LabSpecimen::STATUS_AWAITING,
                        $actor->id,
                        "Replacement specimen generated for rejected specimen {$locked->specimen_no}. Awaiting collection and receipt."
                    );

                    $replacementBarcodes[] = $replacement->specimen_no;
                }
            }

            $labRequest = $locked->labRequest;
            if ($labRequest && $labRequest->doctor_id) {
                $repNote = ! empty($replacementBarcodes)
                    ? ' New replacement Specimen ID(s): ' . implode(', ', $replacementBarcodes) . '.'
                    : '';
                NotificationService::notifyUser(
                    $labRequest->doctor_id,
                    'lab_specimen_rejected',
                    'Laboratory Specimen Rejected — Recollection Required',
                    "Specimen {$locked->specimen_no} for {$labRequest->request_no} was rejected: {$reason}.{$repNote}",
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
                'description'   => "Specimen [{$locked->specimen_no}] rejected for request [{$labRequest?->request_no}]. Reason: {$reason}"
                    . (! empty($replacementBarcodes) ? ' Replacement(s): ' . implode(', ', $replacementBarcodes) . '.' : ''),
                'loggable_type' => LabSpecimen::class,
                'loggable_id'   => $locked->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => $now,
            ]);

            return $locked->fresh(['replacements', 'testAssignments']);
        });
    }

    /**
     * Associate or receive a replacement/recollected specimen for a rejected specimen.
     * Reuses the auto-generated Awaiting replacement specimen if present (preventing duplicate replacements).
     */
    public function registerReplacement(LabSpecimen $rejectedSpecimen, array $data, User $actor): LabSpecimen
    {
        if (! $rejectedSpecimen->canRecollect()) {
            throw ValidationException::withMessages([
                'specimen' => 'A replacement specimen can only be registered for a Rejected specimen.',
            ]);
        }

        // Check if an auto-generated Awaiting replacement already exists for this rejected specimen
        $existingAwaiting = LabSpecimen::where('replaced_specimen_id', $rejectedSpecimen->id)
            ->where('status', LabSpecimen::STATUS_AWAITING)
            ->first();

        if ($existingAwaiting) {
            if (! empty($data['collection_source'])) {
                return $this->receiveSpecimen($existingAwaiting, $data, $actor);
            }

            return $existingAwaiting;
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

            // Assign affected tests via pivot table (clearing any stale current assignment first)
            $historicalItemIds = SpecimenRequestedTest::where('specimen_id', $rejectedSpecimen->id)
                ->pluck('requested_test_id')
                ->all();
            if (empty($historicalItemIds) && $rejectedSpecimen->lab_request_item_id) {
                $historicalItemIds = [$rejectedSpecimen->lab_request_item_id];
            }

            foreach ($historicalItemIds as $itemId) {
                $item = LabRequestItem::find($itemId);
                if ($item) {
                    $this->assignSpecimenToRequestedTest($replacement, $item, $actor->id);
                }
            }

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
     * Transition an Accepted specimen into Processing and update its assigned requested tests.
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

            $assignedItemIds = $specimen->currentTestAssignments()->pluck('requested_test_id')->all();
            if (empty($assignedItemIds) && $specimen->lab_request_item_id) {
                $assignedItemIds = [$specimen->lab_request_item_id];
            }

            if (! empty($assignedItemIds)) {
                LabRequestItem::whereIn('id', $assignedItemIds)
                    ->whereIn('status', ['Pending', 'Awaiting Specimen', 'Ready for Testing', 'In Progress'])
                    ->update(['status' => 'Processing']);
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
     * Mark accepted/processing specimen(s) for a test item as Completed ONLY when ALL requested tests
     * currently assigned to that specimen have Released results.
     */
    public function markCompletedForItem(LabRequestItem $item, ?User $actor = null): void
    {
        $currentSpecimen = $item->currentSpecimen();
        $candidates = $currentSpecimen
            ? collect([$currentSpecimen])
            : LabSpecimen::where('lab_request_id', $item->lab_request_id)
                ->where(function ($q) use ($item) {
                    $q->where('lab_request_item_id', $item->id)
                      ->orWhereNull('lab_request_item_id');
                })
                ->get();

        foreach ($candidates as $specimen) {
            if (! $specimen->isEligibleForTesting()) {
                continue;
            }
            if (! in_array($specimen->status, [LabSpecimen::STATUS_ACCEPTED, LabSpecimen::STATUS_PROCESSING], true)) {
                continue;
            }

            // Check ALL requested tests currently assigned to this specimen (supports shared specimens!)
            $assignedIds = $specimen->currentTestAssignments()->pluck('requested_test_id')->all();
            if (! empty($assignedIds)) {
                $anyUnreleased = LabRequestItem::whereIn('id', $assignedIds)
                    ->where('status', '!=', 'Cancelled')
                    ->whereDoesntHave('result', fn ($q) => $q->where('status', 'Released'))
                    ->exists();
                if ($anyUnreleased) {
                    continue;
                }
            } elseif ($specimen->lab_request_item_id === null) {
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
                "Specimen lifecycle completed — all assigned test results released ({$item->test_name})."
            );
        }
    }

    /**
     * Assign a specimen as the single current active specimen for a requested test.
     * Transactionally clears any prior current assignment (`is_current = false`, `active_flag = null`)
     * before inserting the new active row (`is_current = true`, `active_flag = 1`).
     */
    protected function assignSpecimenToRequestedTest(
        LabSpecimen $specimen,
        LabRequestItem $item,
        ?int $assignedBy = null,
        ?string $replacementReason = null
    ): SpecimenRequestedTest {
        $now = now();

        // Demote any existing current assignment on this requested test
        SpecimenRequestedTest::where('requested_test_id', $item->id)
            ->where('is_current', true)
            ->where('specimen_id', '!=', $specimen->id)
            ->update([
                'is_current'         => false,
                'active_flag'        => null,
                'replaced_at'        => $now,
                'replacement_reason' => $replacementReason,
                'updated_at'         => $now,
            ]);

        return SpecimenRequestedTest::updateOrCreate(
            [
                'specimen_id'       => $specimen->id,
                'requested_test_id' => $item->id,
            ],
            [
                'is_current'  => true,
                'active_flag' => 1,
                'assigned_at' => $now,
                'assigned_by' => $assignedBy,
                'replaced_at' => null,
            ]
        );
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
