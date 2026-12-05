<?php

namespace App\Services\Pricing;

use App\Models\ActivityLog;
use App\Models\CatalogChangeHistory;
use App\Models\CatalogItemState;
use App\Models\CatalogService;
use App\Models\LabRequest;
use App\Models\LabRequestItem;
use App\Models\LabTest;
use App\Models\RadiologyRequest;
use App\Models\RadiologyRequestItem;
use App\Models\ServicePriceChangeRequest;
use App\Models\ServicePricingHistory;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Authoritative server-side pricing, surcharge, snapshot, and audit history service for LIS & RIS.
 *
 * Enforces:
 *  - Server-side price calculation (never trusts browser-submitted prices or surcharges).
 *  - Mutually exclusive Stat vs. Emergency surcharge selection (never auto-stacked).
 *  - Immutable price snapshots on order submission (catalog edits never alter historical orders).
 *  - Append-only ServicePricingHistory + CatalogChangeHistory + ActivityLog auditing.
 */
class DiagnosticPricingService
{
    public const SURCHARGE_NONE      = 'none';
    public const SURCHARGE_STAT      = 'stat';
    public const SURCHARGE_EMERGENCY = 'emergency';

    /**
     * Resolve single mutually exclusive surcharge from order priority.
     *
     * Rules:
     *  - Routine / Urgent => no surcharge (standard price only)
     *  - STAT             => stat_surcharge only
     *  - Emergency        => emergency_surcharge only
     *  - Never automatically stacks both Stat and Emergency surcharges.
     *
     * @return array{surcharge_type: string, applied_surcharge: float}
     */
    public function resolveSurchargeForPriority(string $priority, float $statSurcharge, float $emergencySurcharge): array
    {
        $normalized = strtolower(trim($priority));

        if ($normalized === 'emergency') {
            $amount = round(max(0.0, $emergencySurcharge), 2);
            return [
                'surcharge_type'    => $amount > 0 ? self::SURCHARGE_EMERGENCY : self::SURCHARGE_NONE,
                'applied_surcharge' => $amount,
            ];
        }

        if ($normalized === 'stat') {
            $amount = round(max(0.0, $statSurcharge), 2);
            return [
                'surcharge_type'    => $amount > 0 ? self::SURCHARGE_STAT : self::SURCHARGE_NONE,
                'applied_surcharge' => $amount,
            ];
        }

        return [
            'surcharge_type'    => self::SURCHARGE_NONE,
            'applied_surcharge' => 0.00,
        ];
    }

    /**
     * Compute server-side snapshot attributes for a single LIS test item.
     */
    public function buildLabItemSnapshot(LabTest $test, string $priority, int $quantity = 1): array
    {
        $qty       = max(1, $quantity);
        $unitPrice = round(max(0.0, (float) ($test->price ?? 0)), 2);
        $surcharge = $this->resolveSurchargeForPriority(
            $priority,
            (float) ($test->stat_surcharge ?? 0),
            (float) ($test->emergency_surcharge ?? 0)
        );
        $subtotal = round(($unitPrice * $qty) + $surcharge['applied_surcharge'], 2);

        return [
            'lab_test_id'        => $test->id,
            'test_code_snapshot' => $test->code,
            'test_name_snapshot' => $test->name,
            'price_snapshot'     => $subtotal,
            'quantity'           => $qty,
            'unit_price'         => $unitPrice,
            'surcharge_type'     => $surcharge['surcharge_type'],
            'applied_surcharge'  => $surcharge['applied_surcharge'],
            'subtotal'           => $subtotal,
            'pricing_snapshot_at'=> now(),
        ];
    }

    /**
     * Snapshot all expanded tests onto a LabRequest and update its immutable server-side totals.
     *
     * @param  Collection<int, LabTest>  $expandedTests
     * @return Collection<int, LabRequestItem>
     */
    public function snapshotLabRequestItems(LabRequest $labRequest, Collection $expandedTests): Collection
    {
        $createdItems    = collect();
        $subtotalAmount  = 0.00;
        $surchargeAmount = 0.00;
        $totalAmount     = 0.00;

        foreach ($expandedTests as $test) {
            $snap = $this->buildLabItemSnapshot($test, (string) $labRequest->priority, 1);

            $item = LabRequestItem::create(array_merge($snap, [
                'lab_request_id' => $labRequest->id,
                'status'         => 'Awaiting Specimen',
            ]));

            $subtotalAmount  += round($snap['unit_price'] * $snap['quantity'], 2);
            $surchargeAmount += $snap['applied_surcharge'];
            $totalAmount     += $snap['subtotal'];

            $createdItems->push($item);
        }

        $labRequest->update([
            'subtotal_amount'  => round($subtotalAmount, 2),
            'surcharge_amount' => round($surchargeAmount, 2),
            'total_amount'     => round($totalAmount, 2),
        ]);

        return $createdItems;
    }

    /**
     * Resolve the active RIS procedure catalog service for a RadiologyRequest
     * and persist its immutable RadiologyRequestItem price snapshot server-side.
     */
    public function snapshotRadiologyRequestItem(
        RadiologyRequest $radiologyRequest,
        ?CatalogService $procedure = null,
        int $quantity = 1
    ): RadiologyRequestItem {
        $qty = max(1, $quantity);

        if (! $procedure && $radiologyRequest->catalog_service_id) {
            $procedure = CatalogService::where('module', 'RIS')->find($radiologyRequest->catalog_service_id);
        }

        if (! $procedure) {
            // Backward-compatible fallback: resolve active catalog procedure by modality
            $procedure = CatalogService::activeRis()
                ->where('modality', $radiologyRequest->modality)
                ->orderBy('id')
                ->first();
        }

        $unitPrice = round(max(0.0, (float) ($procedure?->base_price ?? 0)), 2);
        $surcharge = $this->resolveSurchargeForPriority(
            (string) $radiologyRequest->priority,
            (float) ($procedure?->stat_surcharge ?? 0),
            (float) ($procedure?->emergency_surcharge ?? 0)
        );
        $baseSubtotal = round($unitPrice * $qty, 2);
        $lineTotal    = round($baseSubtotal + $surcharge['applied_surcharge'], 2);

        $item = RadiologyRequestItem::create([
            'radiology_request_id'    => $radiologyRequest->id,
            'catalog_service_id'      => $procedure?->id,
            'procedure_code_snapshot' => $procedure?->code,
            'procedure_name_snapshot' => $procedure?->name ?: "{$radiologyRequest->modality} — {$radiologyRequest->body_part}",
            'modality_snapshot'       => $procedure?->modality ?: $radiologyRequest->modality,
            'quantity'                => $qty,
            'unit_price'              => $unitPrice,
            'surcharge_type'          => $surcharge['surcharge_type'],
            'applied_surcharge'       => $surcharge['applied_surcharge'],
            'subtotal'                => $lineTotal,
            'pricing_snapshot_at'     => now(),
        ]);

        $radiologyRequest->update([
            'catalog_service_id' => $procedure?->id ?? $radiologyRequest->catalog_service_id,
            'subtotal_amount'    => $baseSubtotal,
            'surcharge_amount'   => $surcharge['applied_surcharge'],
            'total_amount'       => $lineTotal,
        ]);

        return $item;
    }

    /**
     * Update an LIS LabTest's catalog metadata, pricing, surcharges, effective date, and active status
     * while recording append-only pricing history and activity audit entries.
     */
    public function updateLabTestPricing(
        LabTest $labTest,
        array $attributes,
        User $actor,
        string $reason,
        ?User $approver = null
    ): LabTest {
        return DB::transaction(function () use ($labTest, $attributes, $actor, $reason, $approver) {
            $state = CatalogItemState::firstOrCreate(
                ['entity_type' => 'lab_test', 'entity_id' => $labTest->id],
                ['status' => $labTest->is_active ? 'active' : 'inactive', 'version' => 1]
            );

            $prevPrice     = $labTest->price;
            $prevStat      = $labTest->stat_surcharge;
            $prevEmergency = $labTest->emergency_surcharge;
            $prevStatus    = $state->status;
            $beforeSnap    = $labTest->toArray();

            $targetStatus = $attributes['status'] ?? ($labTest->is_active ? 'active' : 'inactive');
            $newIsActive  = $targetStatus === 'active';

            $updatePayload = [
                'is_active' => $newIsActive,
            ];

            foreach ([
                'name',
                'lab_test_category_id',
                'specimen_type',
                'price',
                'stat_surcharge',
                'emergency_surcharge',
                'price_effective_date',
            ] as $field) {
                if (array_key_exists($field, $attributes)) {
                    $updatePayload[$field] = $attributes[$field];
                }
            }

            $labTest->update($updatePayload);
            $fresh = $labTest->fresh();

            $newVersion = $state->version + 1;
            $state->update([
                'status'         => $targetStatus,
                'effective_from' => $fresh->price_effective_date ?? $state->effective_from,
                'version'        => $newVersion,
                'retired_at'     => $targetStatus === 'retired' ? now() : null,
                'updated_by'     => $actor->id,
            ]);

            ServicePricingHistory::create([
                'service_type'                 => ServicePricingHistory::TYPE_LAB_TEST,
                'service_id'                   => $fresh->id,
                'service_code'                 => $fresh->code,
                'service_name'                 => $fresh->name,
                'previous_price'               => $prevPrice,
                'new_price'                    => $fresh->price,
                'previous_stat_surcharge'      => $prevStat,
                'new_stat_surcharge'           => $fresh->stat_surcharge,
                'previous_emergency_surcharge' => $prevEmergency,
                'new_emergency_surcharge'      => $fresh->emergency_surcharge,
                'previous_status'              => $prevStatus,
                'new_status'                   => $targetStatus,
                'effective_date'               => $fresh->price_effective_date ?? now()->toDateString(),
                'changed_by'                   => $actor->id,
                'approved_by'                  => $approver?->id ?? $actor->id,
                'reason'                       => $reason,
            ]);

            CatalogChangeHistory::create([
                'entity_type'     => 'lab_test',
                'entity_id'       => $fresh->id,
                'version'         => $newVersion,
                'action'          => 'pricing_updated',
                'before_snapshot' => $beforeSnap,
                'after_snapshot'  => $fresh->toArray(),
                'reason'          => $reason,
                'changed_by'      => $actor->id,
            ]);

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'LIS Test Pricing Updated',
                'module'        => 'Laboratory',
                'description'   => sprintf(
                    'Admin updated LIS test [%s: %s] price ₱%s -> ₱%s (STAT: ₱%s, Emergency: ₱%s, Status: %s). Reason: %s',
                    $fresh->code,
                    $fresh->name,
                    number_format((float) $prevPrice, 2),
                    number_format((float) $fresh->price, 2),
                    number_format((float) $fresh->stat_surcharge, 2),
                    number_format((float) $fresh->emergency_surcharge, 2),
                    $targetStatus,
                    $reason
                ),
                'loggable_type' => LabTest::class,
                'loggable_id'   => $fresh->id,
                'ip_address'    => request()?->ip(),
                'logged_at'     => now(),
            ]);

            return $fresh;
        });
    }

    /**
     * Create a new LIS LabTest under Admin operational management with initial pricing audit log.
     */
    public function createLabTest(array $attributes, User $actor, string $reason): LabTest
    {
        return DB::transaction(function () use ($attributes, $actor, $reason) {
            $status = $attributes['status'] ?? 'active';

            $labTest = LabTest::create([
                'code'                 => strtoupper(trim((string) $attributes['code'])),
                'name'                 => trim((string) $attributes['name']),
                'lab_test_category_id' => $attributes['lab_test_category_id'],
                'specimen_type'        => $attributes['specimen_type'] ?? null,
                'required_container'   => $attributes['required_container'] ?? null,
                'price'                => round((float) $attributes['price'], 2),
                'stat_surcharge'       => round((float) ($attributes['stat_surcharge'] ?? 0), 2),
                'emergency_surcharge'  => round((float) ($attributes['emergency_surcharge'] ?? 0), 2),
                'price_effective_date' => $attributes['price_effective_date'] ?? now()->toDateString(),
                'is_active'            => $status === 'active',
                'availability_status'  => $status === 'active' ? LabTest::AVAILABILITY_AVAILABLE : LabTest::AVAILABILITY_UNAVAILABLE,
            ]);

            CatalogItemState::create([
                'entity_type'    => 'lab_test',
                'entity_id'      => $labTest->id,
                'status'         => $status,
                'effective_from' => $labTest->price_effective_date,
                'version'        => 1,
                'updated_by'     => $actor->id,
            ]);

            ServicePricingHistory::create([
                'service_type'                 => ServicePricingHistory::TYPE_LAB_TEST,
                'service_id'                   => $labTest->id,
                'service_code'                 => $labTest->code,
                'service_name'                 => $labTest->name,
                'previous_price'               => null,
                'new_price'                    => $labTest->price,
                'previous_stat_surcharge'      => null,
                'new_stat_surcharge'           => $labTest->stat_surcharge,
                'previous_emergency_surcharge' => null,
                'new_emergency_surcharge'      => $labTest->emergency_surcharge,
                'previous_status'              => null,
                'new_status'                   => $status,
                'effective_date'               => $labTest->price_effective_date,
                'changed_by'                   => $actor->id,
                'approved_by'                  => $actor->id,
                'reason'                       => $reason,
            ]);

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'LIS Test Created',
                'module'        => 'Laboratory',
                'description'   => sprintf('Admin created LIS test [%s: %s] at ₱%s. Reason: %s', $labTest->code, $labTest->name, number_format((float) $labTest->price, 2), $reason),
                'loggable_type' => LabTest::class,
                'loggable_id'   => $labTest->id,
                'ip_address'    => request()?->ip(),
                'logged_at'     => now(),
            ]);

            return $labTest;
        });
    }

    /**
     * Create a new RIS Procedure in catalog_services (`module = 'RIS'`) with append-only pricing history.
     */
    public function createRisProcedure(array $attributes, User $actor, string $reason): CatalogService
    {
        return DB::transaction(function () use ($attributes, $actor, $reason) {
            $status = $attributes['status'] ?? 'active';

            $proc = CatalogService::create([
                'code'                => strtoupper(trim((string) $attributes['code'])),
                'name'                => trim((string) $attributes['name']),
                'module'              => 'RIS',
                'category'            => $attributes['category'] ?? 'Diagnostic Imaging',
                'modality'            => $attributes['modality'],
                'default_body_part'   => $attributes['default_body_part'] ?? null,
                'covered_regions'     => $attributes['covered_regions'] ?? null,
                'preparation_notes'   => $attributes['preparation_notes'] ?? null,
                'description'         => $attributes['description'] ?? null,
                'base_price'          => round((float) $attributes['base_price'], 2),
                'stat_surcharge'      => round((float) ($attributes['stat_surcharge'] ?? 0), 2),
                'emergency_surcharge' => round((float) ($attributes['emergency_surcharge'] ?? 0), 2),
                'status'              => $status,
                'effective_from'      => $attributes['effective_from'] ?? now()->toDateString(),
                'version'             => 1,
                'created_by'          => $actor->id,
                'updated_by'          => $actor->id,
            ]);

            ServicePricingHistory::create([
                'service_type'                 => ServicePricingHistory::TYPE_RIS_PROCEDURE,
                'service_id'                   => $proc->id,
                'service_code'                 => $proc->code,
                'service_name'                 => $proc->name,
                'previous_price'               => null,
                'new_price'                    => $proc->base_price,
                'previous_stat_surcharge'      => null,
                'new_stat_surcharge'           => $proc->stat_surcharge,
                'previous_emergency_surcharge' => null,
                'new_emergency_surcharge'      => $proc->emergency_surcharge,
                'previous_status'              => null,
                'new_status'                   => $status,
                'effective_date'               => $proc->effective_from,
                'changed_by'                   => $actor->id,
                'approved_by'                  => $actor->id,
                'reason'                       => $reason,
            ]);

            CatalogChangeHistory::create([
                'entity_type'    => 'ris_procedure',
                'entity_id'      => $proc->id,
                'version'        => 1,
                'action'         => 'created',
                'after_snapshot' => $proc->toArray(),
                'reason'         => $reason,
                'changed_by'     => $actor->id,
            ]);

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'RIS Procedure Created',
                'module'        => 'Radiology',
                'description'   => sprintf('Admin created RIS procedure [%s: %s] at ₱%s. Reason: %s', $proc->code, $proc->name, number_format((float) $proc->base_price, 2), $reason),
                'loggable_type' => CatalogService::class,
                'loggable_id'   => $proc->id,
                'ip_address'    => request()?->ip(),
                'logged_at'     => now(),
            ]);

            return $proc;
        });
    }

    /**
     * Update an RIS Procedure's catalog metadata, pricing, surcharges, effective date, and status.
     */
    public function updateRisProcedurePricing(
        CatalogService $procedure,
        array $attributes,
        User $actor,
        string $reason,
        ?User $approver = null
    ): CatalogService {
        return DB::transaction(function () use ($procedure, $attributes, $actor, $reason, $approver) {
            $prevPrice     = $procedure->base_price;
            $prevStat      = $procedure->stat_surcharge;
            $prevEmergency = $procedure->emergency_surcharge;
            $prevStatus    = $procedure->status;
            $beforeSnap    = $procedure->toArray();

            $newVersion = $procedure->version + 1;
            $updatePayload = [
                'version'    => $newVersion,
                'updated_by' => $actor->id,
            ];

            foreach ([
                'name',
                'category',
                'modality',
                'default_body_part',
                'covered_regions',
                'preparation_notes',
                'description',
                'base_price',
                'stat_surcharge',
                'emergency_surcharge',
                'effective_from',
                'status',
            ] as $field) {
                if (array_key_exists($field, $attributes)) {
                    $updatePayload[$field] = $attributes[$field];
                }
            }

            $procedure->update($updatePayload);
            $fresh = $procedure->fresh();

            ServicePricingHistory::create([
                'service_type'                 => ServicePricingHistory::TYPE_RIS_PROCEDURE,
                'service_id'                   => $fresh->id,
                'service_code'                 => $fresh->code,
                'service_name'                 => $fresh->name,
                'previous_price'               => $prevPrice,
                'new_price'                    => $fresh->base_price,
                'previous_stat_surcharge'      => $prevStat,
                'new_stat_surcharge'           => $fresh->stat_surcharge,
                'previous_emergency_surcharge' => $prevEmergency,
                'new_emergency_surcharge'      => $fresh->emergency_surcharge,
                'previous_status'              => $prevStatus,
                'new_status'                   => $fresh->status,
                'effective_date'               => $fresh->effective_from ?? now()->toDateString(),
                'changed_by'                   => $actor->id,
                'approved_by'                  => $approver?->id ?? $actor->id,
                'reason'                       => $reason,
            ]);

            CatalogChangeHistory::create([
                'entity_type'     => 'ris_procedure',
                'entity_id'       => $fresh->id,
                'version'         => $newVersion,
                'action'          => 'pricing_updated',
                'before_snapshot' => $beforeSnap,
                'after_snapshot'  => $fresh->toArray(),
                'reason'          => $reason,
                'changed_by'      => $actor->id,
            ]);

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'RIS Procedure Pricing Updated',
                'module'        => 'Radiology',
                'description'   => sprintf(
                    'Admin updated RIS procedure [%s: %s] price ₱%s -> ₱%s (STAT: ₱%s, Emergency: ₱%s, Status: %s). Reason: %s',
                    $fresh->code,
                    $fresh->name,
                    number_format((float) $prevPrice, 2),
                    number_format((float) $fresh->base_price, 2),
                    number_format((float) $fresh->stat_surcharge, 2),
                    number_format((float) $fresh->emergency_surcharge, 2),
                    $fresh->status,
                    $reason
                ),
                'loggable_type' => CatalogService::class,
                'loggable_id'   => $fresh->id,
                'ip_address'    => request()?->ip(),
                'logged_at'     => now(),
            ]);

            return $fresh;
        });
    }

    /**
     * Approve and publish a Department Head's price change request (Admin action only).
     */
    public function approvePriceChangeRequest(
        ServicePriceChangeRequest $changeRequest,
        User $admin,
        ?string $reviewNotes = null
    ): ServicePriceChangeRequest {
        return DB::transaction(function () use ($changeRequest, $admin, $reviewNotes) {
            $reason = trim($changeRequest->reason . ($reviewNotes ? " | Admin approval: {$reviewNotes}" : ''));

            if ($changeRequest->service_type === ServicePricingHistory::TYPE_LAB_TEST) {
                $labTest = LabTest::findOrFail($changeRequest->service_id);
                $this->updateLabTestPricing($labTest, [
                    'price'                => $changeRequest->proposed_price,
                    'stat_surcharge'       => $changeRequest->proposed_stat_surcharge,
                    'emergency_surcharge'  => $changeRequest->proposed_emergency_surcharge,
                    'price_effective_date' => $changeRequest->proposed_effective_date?->toDateString() ?? now()->toDateString(),
                ], $admin, $reason, $admin);
            } else {
                $proc = CatalogService::where('module', 'RIS')->findOrFail($changeRequest->service_id);
                $this->updateRisProcedurePricing($proc, [
                    'base_price'          => $changeRequest->proposed_price,
                    'stat_surcharge'      => $changeRequest->proposed_stat_surcharge,
                    'emergency_surcharge' => $changeRequest->proposed_emergency_surcharge,
                    'effective_from'      => $changeRequest->proposed_effective_date?->toDateString() ?? now()->toDateString(),
                ], $admin, $reason, $admin);
            }

            $changeRequest->update([
                'status'       => ServicePriceChangeRequest::STATUS_APPROVED,
                'reviewed_by'  => $admin->id,
                'reviewed_at'  => now(),
                'review_notes' => $reviewNotes,
            ]);

            return $changeRequest->fresh();
        });
    }
}
