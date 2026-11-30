<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Patient Admissions table (`patient_admissions`) for authoritative inpatient admission/discharge tracking
        if (! Schema::hasTable('patient_admissions')) {
            Schema::create('patient_admissions', function (Blueprint $table) {
                $table->id();
                $table->string('admission_no', 64)->unique();
                $table->unsignedBigInteger('patient_id')->index();
                $table->unsignedBigInteger('attending_doctor_id')->nullable()->index();
                $table->string('ward', 128)->nullable();
                $table->string('bed_number', 64)->nullable();
                $table->string('status', 32)->default('Admitted')->index(); // Admitted, Discharged
                $table->timestamp('admitted_at')->useCurrent()->index();
                $table->timestamp('discharged_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 2. Additive admission columns on `patients`
        if (Schema::hasTable('patients')) {
            Schema::table('patients', function (Blueprint $table) {
                if (! Schema::hasColumn('patients', 'admission_status')) {
                    $table->string('admission_status', 32)->nullable()->after('patient_type');
                }
                if (! Schema::hasColumn('patients', 'admission_no')) {
                    $table->string('admission_no', 64)->nullable()->after('admission_status')->index();
                }
                if (! Schema::hasColumn('patients', 'admitted_at')) {
                    $table->timestamp('admitted_at')->nullable()->after('bed_number');
                }
                if (! Schema::hasColumn('patients', 'discharged_at')) {
                    $table->timestamp('discharged_at')->nullable()->after('admitted_at');
                }
            });
        }

        // 3. Additive prescription requirement & discount eligibility columns on `pharmacy_products`
        if (Schema::hasTable('pharmacy_products')) {
            Schema::table('pharmacy_products', function (Blueprint $table) {
                if (! Schema::hasColumn('pharmacy_products', 'requires_prescription')) {
                    $table->boolean('requires_prescription')->default(false)->after('requires_expiration_tracking')->index();
                }
                if (! Schema::hasColumn('pharmacy_products', 'is_discount_eligible')) {
                    $table->boolean('is_discount_eligible')->default(true)->after('requires_prescription')->index();
                }
            });

            // Mark restricted prescription-only antibiotics (Cefuroxime & Azithromycin) as requiring prescription by default
            DB::table('pharmacy_products')
                ->whereIn('sku', ['MED-005', 'MED-012'])
                ->update(['requires_prescription' => true]);
        }

        // 4. Additive columns on `pharmacy_pos_transactions`
        if (Schema::hasTable('pharmacy_pos_transactions')) {
            Schema::table('pharmacy_pos_transactions', function (Blueprint $table) {
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'patient_admission_id')) {
                    $table->unsignedBigInteger('patient_admission_id')->nullable()->after('patient_id')->index();
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'admission_status_snapshot')) {
                    $table->string('admission_status_snapshot', 32)->nullable()->after('ward_room');
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'billing_forwarding_status')) {
                    $table->string('billing_forwarding_status', 64)->nullable()->after('charge_status')->index();
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'receipt_type')) {
                    $table->string('receipt_type', 64)->nullable()->after('billing_forwarding_status');
                }
                if (! Schema::hasColumn('pharmacy_pos_transactions', 'patient_id_number')) {
                    $table->string('patient_id_number', 128)->nullable()->after('discount_reference');
                }
            });
        }

        // 5. Additive snapshot columns on `pharmacy_pos_transaction_items`
        if (Schema::hasTable('pharmacy_pos_transaction_items')) {
            Schema::table('pharmacy_pos_transaction_items', function (Blueprint $table) {
                if (! Schema::hasColumn('pharmacy_pos_transaction_items', 'pharmacy_product_id')) {
                    $table->unsignedBigInteger('pharmacy_product_id')->nullable()->after('prescription_item_id')->index();
                }
                if (! Schema::hasColumn('pharmacy_pos_transaction_items', 'original_selling_price')) {
                    $table->decimal('original_selling_price', 12, 2)->nullable()->after('unit_price');
                }
                if (! Schema::hasColumn('pharmacy_pos_transaction_items', 'is_discount_eligible')) {
                    $table->boolean('is_discount_eligible')->default(true)->after('line_subtotal');
                }
                if (! Schema::hasColumn('pharmacy_pos_transaction_items', 'requires_prescription')) {
                    $table->boolean('requires_prescription')->default(false)->after('is_discount_eligible');
                }
            });

            DB::table('pharmacy_pos_transaction_items')
                ->whereNull('original_selling_price')
                ->update(['original_selling_price' => DB::raw('unit_price')]);
        }

        // 6. Additive columns on `pharmacy_price_adjustments` and `pharmacy_price_histories`
        if (Schema::hasTable('pharmacy_price_adjustments')) {
            Schema::table('pharmacy_price_adjustments', function (Blueprint $table) {
                if (! Schema::hasColumn('pharmacy_price_adjustments', 'adjustment_type')) {
                    $table->string('adjustment_type', 64)->default('Price Correction')->after('pharmacy_product_id')->index();
                }
                if (! Schema::hasColumn('pharmacy_price_adjustments', 'adjusted_by')) {
                    $table->unsignedBigInteger('adjusted_by')->nullable()->after('requested_by')->index();
                }
                if (! Schema::hasColumn('pharmacy_price_adjustments', 'adjusted_at')) {
                    $table->timestamp('adjusted_at')->nullable()->after('requested_at');
                }
            });
        }

        if (Schema::hasTable('pharmacy_price_histories')) {
            Schema::table('pharmacy_price_histories', function (Blueprint $table) {
                if (! Schema::hasColumn('pharmacy_price_histories', 'adjustment_type')) {
                    $table->string('adjustment_type', 64)->default('Price Correction')->after('sku')->index();
                }
                if (! Schema::hasColumn('pharmacy_price_histories', 'adjusted_by')) {
                    $table->unsignedBigInteger('adjusted_by')->nullable()->after('implemented_by_user_id')->index();
                }
                if (! Schema::hasColumn('pharmacy_price_histories', 'adjusted_at')) {
                    $table->timestamp('adjusted_at')->nullable()->after('effective_date')->index();
                }
            });
        }

        // 7. Inpatient Billing Forwarding Records table (`pharmacy_billing_forwardings`)
        if (! Schema::hasTable('pharmacy_billing_forwardings')) {
            Schema::create('pharmacy_billing_forwardings', function (Blueprint $table) {
                $table->id();
                $table->string('forwarding_no', 64)->unique();
                $table->string('idempotency_key', 128)->unique();
                $table->unsignedBigInteger('pharmacy_pos_transaction_id')->unique();
                $table->string('transaction_reference', 64)->index();
                $table->unsignedBigInteger('patient_id')->index();
                $table->unsignedBigInteger('patient_admission_id')->nullable()->index();
                $table->string('patient_reference', 64)->index();
                $table->string('admission_reference', 64)->index();
                $table->timestamp('transaction_date')->index();
                $table->longText('items_payload');
                $table->decimal('total_charge', 12, 2)->default(0.00);
                $table->string('pharmacy_department', 150)->default('Central Hospital Pharmacy (PMS)');
                $table->string('receiving_subsystem', 150)->default('Hospital Inpatient Billing Subsystem');
                $table->string('external_billing_reference', 128)->nullable()->index();
                $table->string('status', 64)->default('Pending')->index(); // Pending, Processing, Successfully Forwarded, Failed, Retry Required
                $table->string('integration_mode', 64)->default('Pending External Billing Contract');
                $table->unsignedInteger('attempts')->default(0);
                $table->timestamp('forwarded_at')->nullable();
                $table->timestamp('last_attempted_at')->nullable();
                $table->text('error_message')->nullable();
                $table->unsignedBigInteger('forwarded_by')->nullable()->index();
                $table->timestamps();
            });
        }

        // 8. Subsystem Order Requests tables (`pharmacy_order_requests` & `pharmacy_order_request_items`)
        if (! Schema::hasTable('pharmacy_order_requests')) {
            Schema::create('pharmacy_order_requests', function (Blueprint $table) {
                $table->id();
                $table->string('order_reference', 64)->unique();
                $table->string('requesting_department', 150)->default('Central Hospital Pharmacy (PMS)');
                $table->string('destination_subsystem', 150)->index();
                $table->unsignedBigInteger('requested_by')->index();
                $table->timestamp('request_date')->useCurrent()->index();
                $table->text('reason');
                $table->string('status', 64)->default('Draft')->index(); // Draft, Submitted, Received by Subsystem, Approved, Partially Fulfilled, Fulfilled, Rejected, Cancelled
                $table->string('integration_status', 64)->default('Pending Subsystem Integration');
                $table->string('external_subsystem_reference', 128)->nullable();
                $table->text('integration_error')->nullable();
                $table->string('approved_by_name', 150)->nullable();
                $table->unsignedBigInteger('approved_by_user_id')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->text('approval_notes')->nullable();
                $table->string('fulfilled_by_name', 150)->nullable();
                $table->unsignedBigInteger('fulfilled_by_user_id')->nullable();
                $table->timestamp('fulfilled_at')->nullable();
                $table->text('fulfillment_notes')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->text('cancellation_reason')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('pharmacy_order_request_items')) {
            Schema::create('pharmacy_order_request_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pharmacy_order_request_id')->index();
                $table->unsignedBigInteger('pharmacy_product_id')->nullable()->index();
                $table->string('medicine_code', 64)->nullable();
                $table->string('product_name', 255);
                $table->string('generic_name', 255)->nullable();
                $table->string('brand_name', 255)->nullable();
                $table->string('strength', 100)->nullable();
                $table->string('dosage_form', 100)->nullable();
                $table->string('unit', 50)->default('unit');
                $table->integer('current_stock')->default(0);
                $table->integer('quantity_requested');
                $table->integer('quantity_fulfilled')->default(0);
                $table->string('specifications', 255)->nullable();
                $table->timestamps();
            });
        }

        // 9. Seed Granular Permissions for Pricing Adjustments, Billing Forwarding, and Subsystem Orders
        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role') && Schema::hasTable('roles')) {
            $now = now();
            $permissions = [
                ['slug' => 'pms.pricing.manage',  'name' => 'Adjust & Manage Product Pricing',            'module' => 'Pharmacy'],
                ['slug' => 'pms.billing.forward', 'name' => 'Forward & Retry Inpatient Billing Charges',  'module' => 'Pharmacy'],
                ['slug' => 'pms.orders.manage',   'name' => 'Create & Manage Subsystem Order Requests',   'module' => 'Pharmacy'],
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

            $roleMap = [
                'pharmacist'  => ['pms.pricing.manage', 'pms.billing.forward', 'pms.orders.manage'],
                'admin'       => ['pms.pricing.manage', 'pms.billing.forward', 'pms.orders.manage'],
                'super_admin' => ['pms.pricing.manage', 'pms.billing.forward', 'pms.orders.manage'],
            ];

            $roleIds = DB::table('roles')->whereIn('slug', array_keys($roleMap))->pluck('id', 'slug');
            $permIds = DB::table('permissions')->whereIn('slug', array_column($permissions, 'slug'))->pluck('id', 'slug');

            foreach ($roleMap as $roleSlug => $permSlugs) {
                $roleId = $roleIds[$roleSlug] ?? null;
                if (! $roleId) {
                    continue;
                }
                foreach ($permSlugs as $permSlug) {
                    $permId = $permIds[$permSlug] ?? null;
                    if (! $permId) {
                        continue;
                    }
                    DB::table('permission_role')->updateOrInsert(
                        ['permission_id' => $permId, 'role_id' => $roleId],
                        []
                    );
                }
            }
        }
    }

    public function down(): void
    {
        // Additive-only migration per project safeguards.
    }
};

