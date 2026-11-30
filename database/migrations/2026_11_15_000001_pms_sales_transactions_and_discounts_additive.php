<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Additive columns on `pharmacy_pos_transactions` for Sales, Outpatient, Inpatient & Discount Tracking
        if (Schema::hasTable('pharmacy_pos_transactions')) {
            Schema::table('pharmacy_pos_transactions', function (Blueprint $table) {
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'payment_status')) {
                    $table->string('payment_status', 64)->nullable()->after('payment_reference')->index();
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'charge_status')) {
                    $table->string('charge_status', 64)->nullable()->after('payment_status')->index();
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'admission_no')) {
                    $table->string('admission_no', 64)->nullable()->after('patient_id')->index();
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'ward_room')) {
                    $table->string('ward_room', 128)->nullable()->after('admission_no');
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'dispensing_status_snapshot')) {
                    $table->string('dispensing_status_snapshot', 64)->nullable()->after('charge_status');
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'discount_approval_status')) {
                    $table->string('discount_approval_status', 64)->default('Approved')->after('discount_authorized_by');
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'is_finalized')) {
                    $table->boolean('is_finalized')->default(true)->after('status');
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'posted_by')) {
                    $table->unsignedBigInteger('posted_by')->nullable()->after('is_finalized');
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'posted_at')) {
                    $table->timestamp('posted_at')->nullable()->after('posted_by');
                }
            });

            // Backfill existing transactions safely without altering POS behavior
            $existingTxns = DB::table('pharmacy_pos_transactions')->whereNull('payment_status')->get();
            foreach ($existingTxns as $txn) {
                $pType = $txn->patient_type ?: 'Outpatient';
                $status = $txn->status ?: 'Completed';
                $method = $txn->payment_method ?: 'Cash';

                if (in_array($status, ['Voided', 'Refunded'], true)) {
                    $payStatus = $status;
                    $chgStatus = ($pType === 'Inpatient') ? 'Cancelled / Reversed' : $status;
                    $finalized = true;
                } elseif ($pType === 'Inpatient' && $method === 'Hospital Billing') {
                    $payStatus = 'Pending Charge';
                    $chgStatus = 'Pending Charge';
                    $finalized = false;
                } else {
                    $payStatus = 'Paid';
                    $chgStatus = ($pType === 'Inpatient') ? 'Paid' : 'Paid';
                    $finalized = true;
                }

                $admNo = $txn->admission_no;
                $wardRoom = $txn->ward_room;
                if ($pType === 'Inpatient' && $txn->patient_id && (empty($admNo) || empty($wardRoom))) {
                    $pt = DB::table('patients')->where('id', $txn->patient_id)->first();
                    if ($pt) {
                        $admNo = $admNo ?: ('ADM-' . date('Y') . '-' . str_pad((string) $pt->id, 4, '0', STR_PAD_LEFT));
                        $wardParts = array_filter([$pt->ward ?? null, $pt->bed_number ?? null]);
                        $wardRoom = $wardRoom ?: (! empty($wardParts) ? implode(' / ', $wardParts) : 'General Inpatient Ward');
                    }
                }

                DB::table('pharmacy_pos_transactions')
                    ->where('id', $txn->id)
                    ->update([
                        'payment_status'           => $payStatus,
                        'charge_status'            => $chgStatus,
                        'admission_no'             => $admNo,
                        'ward_room'                => $wardRoom,
                        'is_finalized'             => $finalized,
                        'discount_approval_status' => ($txn->discount_type !== 'none' && (float) $txn->discount_amount > 0) ? 'Approved' : 'Approved',
                    ]);
            }
        }

        // 2. Pharmacy Discount & Adjustment Audit History table
        if (! Schema::hasTable('pharmacy_discount_adjustments')) {
            Schema::create('pharmacy_discount_adjustments', function (Blueprint $table) {
                $table->id();
                $table->string('adjustment_no', 64)->unique();
                $table->unsignedBigInteger('pharmacy_pos_transaction_id')->index();
                $table->unsignedBigInteger('patient_id')->nullable()->index();
                $table->string('action_type', 64)->default('Discount Applied'); // POS Discount Applied, Discount Adjusted, Discount Reversed, Approval Updated
                $table->string('previous_discount_type', 64)->nullable();
                $table->string('new_discount_type', 64);
                $table->decimal('previous_discount_rate', 7, 4)->default(0.0000);
                $table->decimal('new_discount_rate', 7, 4)->default(0.0000);
                $table->decimal('gross_amount', 12, 2)->default(0.00);
                $table->decimal('vatable_sales', 12, 2)->default(0.00);
                $table->decimal('vat_exempt_sales', 12, 2)->default(0.00);
                $table->decimal('vat_amount', 12, 2)->default(0.00);
                $table->decimal('previous_discount_amount', 12, 2)->default(0.00);
                $table->decimal('new_discount_amount', 12, 2)->default(0.00);
                $table->decimal('previous_net_amount', 12, 2)->default(0.00);
                $table->decimal('new_net_amount', 12, 2)->default(0.00);
                $table->string('discount_reference', 128)->nullable();
                $table->string('approval_status', 64)->default('Approved')->index();
                $table->text('reason')->nullable();
                $table->unsignedBigInteger('applied_by')->index();
                $table->unsignedBigInteger('authorized_by')->nullable();
                $table->timestamps();
            });
        }

        // 3. Granular Permissions for Pharmacy Sales, Outpatient/Inpatient Transactions, and Discount Management
        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role') && Schema::hasTable('roles')) {
            $now = now();
            $permissions = [
                ['slug' => 'pms.sales.view',       'name' => 'View Pharmacy Sales & Transaction Records', 'module' => 'Pharmacy'],
                ['slug' => 'pms.charges.manage',   'name' => 'Manage Inpatient Medication Charges',       'module' => 'Pharmacy'],
                ['slug' => 'pms.discounts.manage', 'name' => 'Manage & Adjust Pharmacy Discounts',        'module' => 'Pharmacy'],
            ];

            foreach ($permissions as $perm) {
                DB::table('permissions')->updateOrInsert(
                    ['slug' => $perm['slug']],
                    [
                        'name'       => $perm['name'],
                        'module'     => $perm['module'],
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
            }

            $pharmacistRoleId = DB::table('roles')->where('slug', 'pharmacist')->value('id');
            if ($pharmacistRoleId) {
                $permIds = DB::table('permissions')->whereIn('slug', array_column($permissions, 'slug'))->pluck('id');
                foreach ($permIds as $permId) {
                    DB::table('permission_role')->updateOrInsert(
                        ['permission_id' => $permId, 'role_id' => $pharmacistRoleId],
                        []
                    );
                }
            }
        }
    }

    public function down(): void
    {
        // Additive-only migration per project constraints; no destructive operations.
    }
};

