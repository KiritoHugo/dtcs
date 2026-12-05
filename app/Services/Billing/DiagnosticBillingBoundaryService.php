<?php

namespace App\Services\Billing;

use App\Models\ActivityLog;
use App\Models\DiagnosticBillingForwarding;
use App\Models\LabRequest;
use App\Models\RadiologyRequest;
use Illuminate\Support\Facades\DB;

/**
 * DTCS-side Billing / Cashier integration boundary for LIS & RIS orders.
 *
 * Architectural rules:
 *  - DTCS LIS/RIS NEVER acts as a payment collector and NEVER self-marks an order Paid.
 *  - Outpatient orders start as Unpaid; Inpatient orders start as Unpaid (pending Billing confirmation
 *    to establish Charged to Account, while allowing clinical processing without upfront payment).
 *  - Emergency orders record emergency_billing_exception = true and proceed clinically without blocking.
 *  - Only explicit Billing/Cashier confirmation (`applyBillingConfirmation`) updates financial_status
 *    to Paid, Charged to Account, Waived, or Refunded.
 */
class DiagnosticBillingBoundaryService
{
    /**
     * Record or refresh the DTCS-side billing forwarding boundary payload for a LabRequest.
     */
    public function registerLabRequestCharge(LabRequest $labRequest, ?int $actorId = null): DiagnosticBillingForwarding
    {
        $labRequest->loadMissing(['patient', 'items']);

        $isEmergency = strtolower((string) $labRequest->priority) === 'emergency';
        $patientType = $labRequest->patient?->patient_type ?: 'Outpatient';
        $billingMode = $isEmergency
            ? DiagnosticBillingForwarding::MODE_EMERGENCY
            : ($patientType === 'Inpatient'
                ? DiagnosticBillingForwarding::MODE_INPATIENT
                : DiagnosticBillingForwarding::MODE_OUTPATIENT);

        $itemsPayload = $labRequest->items->map(fn ($it) => [
            'catalog_id'        => $it->lab_test_id,
            'code'              => $it->test_code_snapshot,
            'name'              => $it->test_name_snapshot ?: $it->test_name,
            'quantity'          => (int) ($it->quantity ?? 1),
            'unit_price'        => round((float) ($it->unit_price ?? $it->price_snapshot ?? 0), 2),
            'surcharge_type'    => $it->surcharge_type ?? 'none',
            'applied_surcharge' => round((float) ($it->applied_surcharge ?? 0), 2),
            'subtotal'          => round((float) ($it->subtotal ?? $it->price_snapshot ?? 0), 2),
        ])->values()->all();

        // Always start Unpaid; only Billing confirmation establishes Paid or Charged to Account
        $labRequest->update([
            'financial_status'            => $labRequest->financial_status ?: DiagnosticBillingForwarding::FINANCIAL_UNPAID,
            'billing_mode'                => $billingMode,
            'emergency_billing_exception' => $isEmergency,
            'billing_forwarding_status'   => DiagnosticBillingForwarding::FORWARDING_PENDING,
        ]);

        return $this->upsertForwardingRecord(
            orderType: DiagnosticBillingForwarding::ORDER_TYPE_LAB,
            orderId: $labRequest->id,
            orderReference: $labRequest->request_no,
            patientId: (int) $labRequest->patient_id,
            patientType: $patientType,
            billingMode: $billingMode,
            emergencyException: $isEmergency,
            itemsPayload: $itemsPayload,
            subtotalAmount: (float) $labRequest->subtotal_amount,
            surchargeAmount: (float) $labRequest->surcharge_amount,
            totalAmount: (float) $labRequest->total_amount,
            actorId: $actorId ?? $labRequest->doctor_id
        );
    }

    /**
     * Record or refresh the DTCS-side billing forwarding boundary payload for a RadiologyRequest.
     */
    public function registerRadiologyRequestCharge(RadiologyRequest $radiologyRequest, ?int $actorId = null): DiagnosticBillingForwarding
    {
        $radiologyRequest->loadMissing(['patient', 'items']);

        $isEmergency = strtolower((string) $radiologyRequest->priority) === 'emergency';
        $patientType = $radiologyRequest->patient?->patient_type ?: 'Outpatient';
        $billingMode = $isEmergency
            ? DiagnosticBillingForwarding::MODE_EMERGENCY
            : ($patientType === 'Inpatient'
                ? DiagnosticBillingForwarding::MODE_INPATIENT
                : DiagnosticBillingForwarding::MODE_OUTPATIENT);

        $itemsPayload = $radiologyRequest->items->map(fn ($it) => [
            'catalog_id'        => $it->catalog_service_id,
            'code'              => $it->procedure_code_snapshot,
            'name'              => $it->procedure_name_snapshot,
            'modality'          => $it->modality_snapshot,
            'quantity'          => (int) ($it->quantity ?? 1),
            'unit_price'        => round((float) $it->unit_price, 2),
            'surcharge_type'    => $it->surcharge_type ?? 'none',
            'applied_surcharge' => round((float) $it->applied_surcharge, 2),
            'subtotal'          => round((float) $it->subtotal, 2),
        ])->values()->all();

        // Always start Unpaid; only Billing confirmation establishes Paid or Charged to Account
        $radiologyRequest->update([
            'financial_status'            => $radiologyRequest->financial_status ?: DiagnosticBillingForwarding::FINANCIAL_UNPAID,
            'billing_mode'                => $billingMode,
            'emergency_billing_exception' => $isEmergency,
            'billing_forwarding_status'   => DiagnosticBillingForwarding::FORWARDING_PENDING,
        ]);

        return $this->upsertForwardingRecord(
            orderType: DiagnosticBillingForwarding::ORDER_TYPE_RADIOLOGY,
            orderId: $radiologyRequest->id,
            orderReference: $radiologyRequest->request_no,
            patientId: (int) $radiologyRequest->patient_id,
            patientType: $patientType,
            billingMode: $billingMode,
            emergencyException: $isEmergency,
            itemsPayload: $itemsPayload,
            subtotalAmount: (float) $radiologyRequest->subtotal_amount,
            surchargeAmount: (float) $radiologyRequest->surcharge_amount,
            totalAmount: (float) $radiologyRequest->total_amount,
            actorId: $actorId ?? $radiologyRequest->doctor_id
        );
    }

    /**
     * Apply an external Billing / Cashier confirmation to a DTCS diagnostic order.
     * Strictly separated from clinical status — never alters lab_requests.status or radiology_requests.status.
     */
    public function applyBillingConfirmation(
        DiagnosticBillingForwarding $forwarding,
        string $confirmedFinancialStatus,
        string $externalBillingReference,
        ?int $actorId = null
    ): DiagnosticBillingForwarding {
        if (! in_array($confirmedFinancialStatus, DiagnosticBillingForwarding::FINANCIAL_STATUSES, true)) {
            throw new \InvalidArgumentException("Unsupported financial status [{$confirmedFinancialStatus}].");
        }

        if (trim($externalBillingReference) === '') {
            throw new \InvalidArgumentException('An external Billing/Cashier reference is required to confirm financial status.');
        }

        return DB::transaction(function () use ($forwarding, $confirmedFinancialStatus, $externalBillingReference, $actorId) {
            $now = now();

            $forwarding->update([
                'financial_status'           => $confirmedFinancialStatus,
                'forwarding_status'          => DiagnosticBillingForwarding::FORWARDING_CONFIRMED,
                'external_billing_reference' => $externalBillingReference,
                'confirmed_by_external_at'   => $now,
            ]);

            if ($forwarding->order_type === DiagnosticBillingForwarding::ORDER_TYPE_LAB) {
                LabRequest::where('id', $forwarding->order_id)->update([
                    'financial_status'           => $confirmedFinancialStatus,
                    'billing_forwarding_status'  => DiagnosticBillingForwarding::FORWARDING_CONFIRMED,
                    'external_billing_reference' => $externalBillingReference,
                    'billing_confirmed_at'       => $now,
                ]);
            } elseif ($forwarding->order_type === DiagnosticBillingForwarding::ORDER_TYPE_RADIOLOGY) {
                RadiologyRequest::where('id', $forwarding->order_id)->update([
                    'financial_status'           => $confirmedFinancialStatus,
                    'billing_forwarding_status'  => DiagnosticBillingForwarding::FORWARDING_CONFIRMED,
                    'external_billing_reference' => $externalBillingReference,
                    'billing_confirmed_at'       => $now,
                ]);
            }

            ActivityLog::create([
                'user_id'       => $actorId,
                'action'        => 'Billing Status Confirmed',
                'module'        => $forwarding->order_type === DiagnosticBillingForwarding::ORDER_TYPE_LAB ? 'Laboratory' : 'Radiology',
                'description'   => sprintf(
                    'External Billing confirmed [%s] financial status as [%s] (Billing Ref: %s). Clinical status unchanged.',
                    $forwarding->order_reference,
                    $confirmedFinancialStatus,
                    $externalBillingReference
                ),
                'loggable_type' => DiagnosticBillingForwarding::class,
                'loggable_id'   => $forwarding->id,
                'ip_address'    => request()?->ip(),
                'logged_at'     => $now,
            ]);

            return $forwarding->fresh();
        });
    }

    protected function upsertForwardingRecord(
        string $orderType,
        int $orderId,
        string $orderReference,
        int $patientId,
        string $patientType,
        string $billingMode,
        bool $emergencyException,
        array $itemsPayload,
        float $subtotalAmount,
        float $surchargeAmount,
        float $totalAmount,
        ?int $actorId
    ): DiagnosticBillingForwarding {
        $existing = DiagnosticBillingForwarding::where('order_type', $orderType)
            ->where('order_id', $orderId)
            ->first();

        if ($existing) {
            $existing->update([
                'patient_type'        => $patientType,
                'billing_mode'        => $billingMode,
                'emergency_exception' => $emergencyException,
                'items_payload'       => $itemsPayload,
                'subtotal_amount'     => round($subtotalAmount, 2),
                'surcharge_amount'    => round($surchargeAmount, 2),
                'total_amount'        => round($totalAmount, 2),
            ]);

            return $existing->fresh();
        }

        $prefix = $orderType === DiagnosticBillingForwarding::ORDER_TYPE_LAB ? 'DBF-LIS' : 'DBF-RIS';
        $seq    = DiagnosticBillingForwarding::count() + 1;
        do {
            $forwardingNo = $prefix . '-' . date('Ymd') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (DiagnosticBillingForwarding::where('forwarding_no', $forwardingNo)->exists());

        return DiagnosticBillingForwarding::create([
            'forwarding_no'       => $forwardingNo,
            'idempotency_key'     => strtoupper($orderType) . '-' . $orderId . '-' . $orderReference,
            'order_type'          => $orderType,
            'order_id'            => $orderId,
            'order_reference'     => $orderReference,
            'patient_id'          => $patientId,
            'patient_type'        => $patientType,
            'billing_mode'        => $billingMode,
            'emergency_exception' => $emergencyException,
            'items_payload'       => $itemsPayload,
            'subtotal_amount'     => round($subtotalAmount, 2),
            'surcharge_amount'    => round($surchargeAmount, 2),
            'total_amount'        => round($totalAmount, 2),
            'financial_status'    => DiagnosticBillingForwarding::FINANCIAL_UNPAID,
            'forwarding_status'   => DiagnosticBillingForwarding::FORWARDING_PENDING,
            'integration_mode'    => 'Pending External Billing Contract',
            'forwarded_by'        => $actorId,
        ]);
    }
}
