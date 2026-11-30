<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add refund audit columns and make `status` nullable on `pharmacy_pos_transactions`
        if (Schema::hasTable('pharmacy_pos_transactions')) {
            Schema::table('pharmacy_pos_transactions', function (Blueprint $table) {
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'refund_amount')) {
                    $table->decimal('refund_amount', 12, 2)->nullable()->after('void_reason');
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'refund_type')) {
                    $table->string('refund_type', 32)->nullable()->after('refund_amount'); // full, partial
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'refund_reason')) {
                    $table->text('refund_reason')->nullable()->after('refund_type');
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'refunded_by')) {
                    $table->unsignedBigInteger('refunded_by')->nullable()->after('refund_reason')->index();
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'refunded_at')) {
                    $table->timestamp('refunded_at')->nullable()->after('refunded_by');
                }
            });

            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE `pharmacy_pos_transactions` MODIFY COLUMN `status` VARCHAR(32) NULL DEFAULT NULL");
            }
        }

        // 2. Create immutable financial refund audit table (`pharmacy_pos_refunds`)
        if (! Schema::hasTable('pharmacy_pos_refunds')) {
            Schema::create('pharmacy_pos_refunds', function (Blueprint $table) {
                $table->id();
                $table->string('refund_no', 64)->unique();
                $table->unsignedBigInteger('pharmacy_pos_transaction_id')->index();
                $table->string('refund_type', 32)->default('full')->index(); // full | partial
                $table->decimal('refund_amount', 12, 2);
                $table->text('refund_reason');
                $table->string('status', 32)->default('Processed')->index(); // Processed | Failed
                $table->unsignedBigInteger('processed_by')->index();
                $table->timestamp('processed_at')->useCurrent()->index();
                $table->string('idempotency_key', 128)->nullable()->unique();
                $table->timestamps();
            });
        }

        // 3. Reconcile existing transactions safely (Section 9: Existing Transaction Data Migration)
        if (Schema::hasTable('pharmacy_pos_transactions')) {
            $transactions = DB::table('pharmacy_pos_transactions')->get();

            foreach ($transactions as $txn) {
                $currentStatus = $txn->status;
                $updates = [];

                // Backfill dedicated refund audit columns on previously Refunded records
                if ($currentStatus === 'Refunded') {
                    if ($txn->refund_amount === null) {
                        $updates['refund_amount'] = (float) $txn->grand_total;
                    }
                    if (empty($txn->refund_type)) {
                        $updates['refund_type'] = 'full';
                    }
                    if (empty($txn->refund_reason) && ! empty($txn->void_reason)) {
                        $updates['refund_reason'] = $txn->void_reason;
                    }
                    if (empty($txn->refunded_by) && ! empty($txn->voided_by)) {
                        $updates['refunded_by'] = $txn->voided_by;
                    }
                    if (empty($txn->refunded_at) && ! empty($txn->voided_at)) {
                        $updates['refunded_at'] = $txn->voided_at;
                    }

                    // Ensure a corresponding financial refund record exists
                    if (Schema::hasTable('pharmacy_pos_refunds')) {
                        $hasRefundRow = DB::table('pharmacy_pos_refunds')
                            ->where('pharmacy_pos_transaction_id', $txn->id)
                            ->exists();

                        if (! $hasRefundRow) {
                            DB::table('pharmacy_pos_refunds')->insert([
                                'refund_no'                   => 'REF-MIG-' . str_pad((string) $txn->id, 6, '0', STR_PAD_LEFT),
                                'pharmacy_pos_transaction_id' => $txn->id,
                                'refund_type'                 => 'full',
                                'refund_amount'               => (float) $txn->grand_total,
                                'refund_reason'               => $txn->void_reason ?: 'Historical full refund reconciled during lifecycle migration.',
                                'status'                      => 'Processed',
                                'processed_by'                => $txn->voided_by ?: $txn->pharmacist_id,
                                'processed_at'                => $txn->voided_at ?: ($txn->updated_at ?: now()),
                                'created_at'                  => $txn->voided_at ?: now(),
                                'updated_at'                  => $txn->voided_at ?: now(),
                            ]);
                        }
                    }
                } elseif (! in_array($currentStatus, ['Completed', 'Voided', 'Refunded', null], true)) {
                    // Reconcile legacy 'Active' or non-standard statuses based on actual payment & dispensing records
                    $isVoided = ! empty($txn->voided_at) || $txn->payment_status === 'Voided';
                    $isFullRefunded = ! empty($txn->refunded_at)
                        && $txn->refund_type === 'full'
                        && (float) ($txn->refund_amount ?? 0) >= (float) $txn->grand_total;

                    if ($isVoided) {
                        $updates['status'] = 'Voided';
                    } elseif ($isFullRefunded) {
                        $updates['status'] = 'Refunded';
                    } else {
                        $patientType = ucfirst(strtolower((string) ($txn->patient_type ?: 'Outpatient')));
                        if ($patientType === 'Inpatient') {
                            $updates['status'] = ($txn->charge_status === 'Cancelled / Reversed') ? 'Voided' : 'Completed';
                        } else {
                            $isPaid = ($txn->payment_status === 'Paid');
                            $isDispensed = false;

                            if (empty($txn->prescription_id)) {
                                $isDispensed = ($txn->dispensing_status_snapshot !== 'Pending Dispensing');
                            } else {
                                if (in_array($txn->dispensing_status_snapshot, ['Dispensed', 'Partially Dispensed', 'Dispensed (Direct Release)'], true)) {
                                    $isDispensed = true;
                                } else {
                                    $rx = DB::table('prescriptions')->where('id', $txn->prescription_id)->first();
                                    if ($rx && $rx->status === 'Dispensed') {
                                        $isDispensed = true;
                                    } elseif (Schema::hasTable('dispensing_records')) {
                                        $isDispensed = DB::table('dispensing_records')
                                            ->join('prescription_items', 'dispensing_records.prescription_item_id', '=', 'prescription_items.id')
                                            ->where('prescription_items.prescription_id', $txn->prescription_id)
                                            ->exists();
                                    }
                                }
                            }

                            // Only mark Completed if BOTH fully paid AND successfully dispensed
                            $updates['status'] = ($isPaid && $isDispensed) ? 'Completed' : null;
                        }
                    }
                }

                if (! empty($updates)) {
                    DB::table('pharmacy_pos_transactions')
                        ->where('id', $txn->id)
                        ->update($updates);
                }
            }
        }
    }

    public function down(): void
    {
        // Non-destructive down migration: preserve historical records and schema safety
    }
};
