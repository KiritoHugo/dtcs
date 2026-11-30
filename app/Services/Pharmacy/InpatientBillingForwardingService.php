<?php

namespace App\Services\Pharmacy;

use App\Models\ActivityLog;
use App\Models\PharmacyBillingForwarding;
use App\Models\PharmacyPosTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class InpatientBillingForwardingService
{
    /**
     * Optional gateway callback for actual or test-simulated external billing contract execution.
     * Signature: fn(PharmacyBillingForwarding $forwarding): array{success: bool, external_reference?: string, error?: string, status?: string}
     *
     * @var callable|null
     */
    protected static $gatewayHandler = null;

    /**
     * Optional reversal gateway callback for reversing/crediting an already-accepted external billing charge.
     *
     * @var callable|null
     */
    protected static $reversalHandler = null;

    /**
     * Register a custom or simulated billing subsystem gateway handler.
     */
    public static function useGateway(?callable $handler): void
    {
        self::$gatewayHandler = $handler;
    }

    /**
     * Register a custom or simulated billing subsystem reversal/credit handler.
     */
    public static function useReversalGateway(?callable $handler): void
    {
        self::$reversalHandler = $handler;
    }

    /**
     * Simulate a connected billing subsystem that accepts charges and returns an external reference.
     */
    public static function simulateGatewaySuccess(?string $externalReference = null): void
    {
        self::$gatewayHandler = function (PharmacyBillingForwarding $forwarding) use ($externalReference) {
            return [
                'success'            => true,
                'external_reference' => $externalReference ?: ('BIL-EXT-' . date('Ymd') . '-' . str_pad((string) $forwarding->id, 4, '0', STR_PAD_LEFT)),
            ];
        };
    }

    /**
     * Simulate a failing billing subsystem integration (e.g., timeout or connection refusal).
     */
    public static function simulateGatewayFailure(
        string $errorMessage = 'Hospital Billing Subsystem endpoint unreachable (connection timeout).',
        string $failureStatus = PharmacyBillingForwarding::STATUS_FAILED
    ): void {
        self::$gatewayHandler = function () use ($errorMessage, $failureStatus) {
            return [
                'success' => false,
                'error'   => $errorMessage,
                'status'  => $failureStatus,
            ];
        };
    }

    /**
     * Reset gateway handler to default boundary mode (Pending External Billing Contract).
     */
    public static function resetGateway(): void
    {
        self::$gatewayHandler  = null;
        self::$reversalHandler = null;
    }

    /**
     * Create (or retrieve idempotently) the inpatient billing forwarding record for a confirmed
     * active inpatient pharmacy transaction and dispatch via the configured billing boundary.
     */
    public function forwardTransaction(PharmacyPosTransaction $transaction, ?int $actorId = null): PharmacyBillingForwarding
    {
        $transaction->loadMissing(['items', 'patient']);

        $forwarding = DB::transaction(function () use ($transaction, $actorId) {
            $existing = PharmacyBillingForwarding::where('pharmacy_pos_transaction_id', $transaction->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            $idempotencyKey = 'BFW-TXN-' . $transaction->id . '-' . ($transaction->idempotency_key ?: $transaction->transaction_no);

            $existingByKey = PharmacyBillingForwarding::where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existingByKey) {
                return $existingByKey;
            }

            $seq = PharmacyBillingForwarding::count() + 1;
            do {
                $forwardingNo = 'BFW-' . date('Ymd') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (PharmacyBillingForwarding::where('forwarding_no', $forwardingNo)->exists());

            $itemsPayload = $transaction->items->map(function ($item) {
                return [
                    'medicine_code'   => $item->medicine_code,
                    'medication_name' => $item->medication_name,
                    'generic_name'    => $item->generic_name,
                    'brand_name'      => $item->brand_name,
                    'strength'        => $item->strength,
                    'dosage_form'     => $item->dosage_form,
                    'unit'            => $item->unit,
                    'quantity'        => (int) $item->quantity,
                    'unit_price'      => round((float) $item->unit_price, 2),
                    'line_total'      => round((float) $item->line_subtotal, 2),
                ];
            })->values()->all();

            $patientRef   = $transaction->patient?->patient_no ?: ($transaction->resolved_patient_mrn ?: 'UNKNOWN');
            $admissionRef = $transaction->admission_no ?: $transaction->resolved_admission_no;

            $record = PharmacyBillingForwarding::create([
                'forwarding_no'               => $forwardingNo,
                'idempotency_key'             => $idempotencyKey,
                'pharmacy_pos_transaction_id' => $transaction->id,
                'transaction_reference'       => $transaction->transaction_no,
                'patient_id'                  => (int) $transaction->patient_id,
                'patient_admission_id'        => $transaction->patient_admission_id,
                'patient_reference'           => $patientRef,
                'admission_reference'         => $admissionRef,
                'transaction_date'            => $transaction->transacted_at ?: now(),
                'items_payload'               => $itemsPayload,
                'total_charge'                => round((float) $transaction->grand_total, 2),
                'pharmacy_department'         => 'Central Hospital Pharmacy (PMS)',
                'receiving_subsystem'         => 'Hospital Inpatient Billing Subsystem',
                'external_billing_reference'  => null,
                'status'                      => PharmacyBillingForwarding::STATUS_PENDING,
                'integration_mode'            => self::$gatewayHandler !== null
                    ? 'Active Billing Integration Contract'
                    : 'Pending External Billing Contract',
                'attempts'                    => 0,
                'forwarded_at'                => null,
                'last_attempted_at'           => null,
                'error_message'               => null,
                'forwarded_by'                => $actorId ?: $transaction->pharmacist_id,
            ]);

            $transaction->update([
                'billing_forwarding_status' => PharmacyBillingForwarding::STATUS_PENDING,
                'payment_status'            => PharmacyPosTransaction::PAY_UNPAID,
            ]);

            return $record;
        });

        // If an actual or simulated billing subsystem contract handler is registered, execute dispatch
        if (self::$gatewayHandler !== null) {
            return $this->dispatchToBillingSubsystem($forwarding, $actorId);
        }

        return $forwarding->fresh();
    }

    /**
     * Retry forwarding a Pending, Failed, or Retry Required inpatient billing record.
     * Uses the existing record and idempotency key so retries never duplicate charges.
     * Blocks retries on Cancelled, Reversal Pending, Reversed, or Voided transactions.
     */
    public function retryForwarding(PharmacyBillingForwarding $forwarding, ?int $actorId = null): PharmacyBillingForwarding
    {
        return DB::transaction(function () use ($forwarding, $actorId) {
            $locked = PharmacyBillingForwarding::with('transaction')
                ->where('id', $forwarding->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($locked->status, [
                PharmacyBillingForwarding::STATUS_CANCELLED,
                PharmacyBillingForwarding::STATUS_REVERSAL_PENDING,
                PharmacyBillingForwarding::STATUS_REVERSED,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => "Forwarding record [{$locked->forwarding_no}] is [{$locked->status}] and cannot be retried.",
                ]);
            }

            if (
                $locked->transaction
                && (
                    $locked->transaction->status !== PharmacyPosTransaction::STATUS_COMPLETED
                    || $locked->transaction->charge_status === PharmacyPosTransaction::CHARGE_CANCELLED
                )
            ) {
                throw ValidationException::withMessages([
                    'status' => "Transaction [{$locked->transaction_reference}] has been voided or cancelled and cannot be forwarded to billing.",
                ]);
            }

            // Never re-send or duplicate an already forwarded charge
            if (
                $locked->status === PharmacyBillingForwarding::STATUS_FORWARDED
                && ! empty($locked->external_billing_reference)
            ) {
                return $locked;
            }

            if (self::$gatewayHandler === null) {
                $locked->update([
                    'attempts'          => $locked->attempts + 1,
                    'last_attempted_at' => now(),
                    'status'            => PharmacyBillingForwarding::STATUS_PENDING,
                    'integration_mode'  => 'Pending External Billing Contract',
                    'error_message'     => 'External Hospital Billing Subsystem integration contract is not yet connected. Record preserved as Pending.',
                ]);

                $locked->transaction?->update([
                    'billing_forwarding_status' => PharmacyBillingForwarding::STATUS_PENDING,
                    'payment_status'            => PharmacyPosTransaction::PAY_UNPAID,
                ]);

                return $locked->fresh();
            }

            return $this->dispatchToBillingSubsystem($locked, $actorId);
        });
    }

    /**
     * Cancel or initiate a credit reversal for an inpatient billing forwarding record when its
     * parent pharmacy transaction is voided or cancelled (Phase 5 / F-05).
     * - If not yet forwarded: marks `Cancelled` and prevents future retries.
     * - If already `Successfully Forwarded`: preserves `external_billing_reference` and transitions
     *   to `Reversal Pending` (or `Reversed / Credited` when a reversal gateway contract acknowledges it).
     */
    public function cancelOrReverseForwarding(
        PharmacyPosTransaction $transaction,
        ?int $actorId = null,
        string $reason = 'Inpatient pharmacy transaction voided/cancelled.'
    ): ?PharmacyBillingForwarding {
        if (! Schema::hasTable('pharmacy_billing_forwardings')) {
            return null;
        }

        return DB::transaction(function () use ($transaction, $actorId, $reason) {
            $forwarding = PharmacyBillingForwarding::where('pharmacy_pos_transaction_id', $transaction->id)
                ->lockForUpdate()
                ->first();

            if (! $forwarding) {
                return null;
            }

            if (in_array($forwarding->status, [
                PharmacyBillingForwarding::STATUS_CANCELLED,
                PharmacyBillingForwarding::STATUS_REVERSED,
            ], true)) {
                return $forwarding;
            }

            $now = now();
            $hasCancelCols = Schema::hasColumn('pharmacy_billing_forwardings', 'cancelled_at');

            // Case 1: Already accepted by external Hospital Billing Subsystem -> Do NOT erase external reference; trigger Reversal / Credit workflow
            if (
                $forwarding->status === PharmacyBillingForwarding::STATUS_FORWARDED
                && ! empty($forwarding->external_billing_reference)
            ) {
                $newStatus   = PharmacyBillingForwarding::STATUS_REVERSAL_PENDING;
                $reversalRef = null;

                if (self::$reversalHandler !== null) {
                    $revHandler = self::$reversalHandler;
                    $revResult  = $revHandler($forwarding, $reason);
                    if (! empty($revResult['success'])) {
                        $newStatus   = PharmacyBillingForwarding::STATUS_REVERSED;
                        $reversalRef = $revResult['reversal_reference'] ?? ('REV-' . $forwarding->external_billing_reference);
                    }
                }

                $updatePayload = [
                    'status'        => $newStatus,
                    'error_message' => "Credit/Reversal initiated ({$newStatus}) for external ref [{$forwarding->external_billing_reference}]: {$reason}",
                ];

                if ($hasCancelCols) {
                    $updatePayload['cancelled_by']        = $actorId;
                    $updatePayload['cancelled_at']        = $now;
                    $updatePayload['cancellation_reason'] = $reason;
                    if ($reversalRef) {
                        $updatePayload['reversal_reference'] = $reversalRef;
                    }
                }

                $forwarding->update($updatePayload);
                $transaction->update(['billing_forwarding_status' => $newStatus]);

                ActivityLog::create([
                    'user_id'       => $actorId ?: $transaction->pharmacist_id,
                    'action'        => "Inpatient Billing Forwarding {$newStatus}",
                    'module'        => 'Pharmacy',
                    'description'   => "Initiated billing reversal ({$newStatus}) for forwarded charge [{$forwarding->forwarding_no}] (Ext Ref: {$forwarding->external_billing_reference}). Reason: {$reason}",
                    'loggable_type' => PharmacyBillingForwarding::class,
                    'loggable_id'   => $forwarding->id,
                    'ip_address'    => request()?->ip(),
                    'logged_at'     => $now,
                ]);

                return $forwarding->fresh();
            }

            // Case 2: Not yet accepted by external billing (Pending, Failed, Retry Required) -> Mark Cancelled and block retries
            $updatePayload = [
                'status'        => PharmacyBillingForwarding::STATUS_CANCELLED,
                'error_message' => "Cancelled before external billing acceptance: {$reason}",
            ];

            if ($hasCancelCols) {
                $updatePayload['cancelled_by']        = $actorId;
                $updatePayload['cancelled_at']        = $now;
                $updatePayload['cancellation_reason'] = $reason;
            }

            $forwarding->update($updatePayload);
            $transaction->update(['billing_forwarding_status' => PharmacyBillingForwarding::STATUS_CANCELLED]);

            ActivityLog::create([
                'user_id'       => $actorId ?: $transaction->pharmacist_id,
                'action'        => 'Inpatient Billing Forwarding Cancelled',
                'module'        => 'Pharmacy',
                'description'   => "Cancelled unforwarded inpatient billing record [{$forwarding->forwarding_no}] for transaction [{$transaction->transaction_no}]. Reason: {$reason}",
                'loggable_type' => PharmacyBillingForwarding::class,
                'loggable_id'   => $forwarding->id,
                'ip_address'    => request()?->ip(),
                'logged_at'     => $now,
            ]);

            return $forwarding->fresh();
        });
    }

    /**
     * Execute the billing subsystem gateway call and persist status & external reference.
     */
    protected function dispatchToBillingSubsystem(PharmacyBillingForwarding $forwarding, ?int $actorId = null): PharmacyBillingForwarding
    {
        $forwarding->update([
            'status'            => PharmacyBillingForwarding::STATUS_PROCESSING,
            'attempts'          => $forwarding->attempts + 1,
            'last_attempted_at' => now(),
        ]);

        try {
            $handler = self::$gatewayHandler;
            $response = $handler ? $handler($forwarding) : ['success' => false, 'status' => PharmacyBillingForwarding::STATUS_PENDING];

            if (! empty($response['success'])) {
                $extRef = $response['external_reference']
                    ?? ('BIL-EXT-' . date('Ymd') . '-' . str_pad((string) $forwarding->id, 4, '0', STR_PAD_LEFT));

                $forwarding->update([
                    'status'                     => PharmacyBillingForwarding::STATUS_FORWARDED,
                    'external_billing_reference' => $extRef,
                    'integration_mode'           => 'Active Billing Integration Contract',
                    'forwarded_at'               => now(),
                    'error_message'              => null,
                ]);

                // Update transaction forwarding status while keeping payment_status Unpaid
                $forwarding->transaction?->update([
                    'billing_forwarding_status' => PharmacyBillingForwarding::STATUS_FORWARDED,
                    'charge_status'             => PharmacyPosTransaction::CHARGE_POSTED,
                    'payment_status'            => PharmacyPosTransaction::PAY_UNPAID,
                    'posted_by'                 => $actorId ?: $forwarding->forwarded_by,
                    'posted_at'                 => now(),
                ]);

                try {
                    ActivityLog::create([
                        'user_id'       => $actorId ?: $forwarding->forwarded_by,
                        'action'        => 'Inpatient Charge Forwarded to Billing',
                        'module'        => 'Pharmacy',
                        'description'   => "Inpatient charge [{$forwarding->transaction_reference}] (₱" . number_format((float) $forwarding->total_charge, 2) . ") forwarded to Hospital Billing. External Ref: {$extRef}.",
                        'loggable_type' => PharmacyBillingForwarding::class,
                        'loggable_id'   => $forwarding->id,
                        'ip_address'    => request()?->ip(),
                        'logged_at'     => now(),
                    ]);
                } catch (\Throwable) {
                }
            } else {
                $failStatus = $response['status'] ?? PharmacyBillingForwarding::STATUS_FAILED;
                if (! in_array($failStatus, [PharmacyBillingForwarding::STATUS_FAILED, PharmacyBillingForwarding::STATUS_RETRY, PharmacyBillingForwarding::STATUS_PENDING], true)) {
                    $failStatus = PharmacyBillingForwarding::STATUS_FAILED;
                }
                $errMsg = $response['error'] ?? 'Billing subsystem rejected or failed to acknowledge charge forwarding.';

                $forwarding->update([
                    'status'        => $failStatus,
                    'error_message' => $errMsg,
                ]);

                $forwarding->transaction?->update([
                    'billing_forwarding_status' => $failStatus,
                    'payment_status'            => PharmacyPosTransaction::PAY_UNPAID,
                ]);
            }
        } catch (\Throwable $e) {
            $forwarding->update([
                'status'        => PharmacyBillingForwarding::STATUS_FAILED,
                'error_message' => $e->getMessage(),
            ]);

            $forwarding->transaction?->update([
                'billing_forwarding_status' => PharmacyBillingForwarding::STATUS_FAILED,
                'payment_status'            => PharmacyPosTransaction::PAY_UNPAID,
            ]);
        }

        return $forwarding->fresh();
    }
}

