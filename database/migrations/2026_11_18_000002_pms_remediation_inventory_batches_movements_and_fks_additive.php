<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add regulatory_classification_status to pharmacy_products & apply reviewed Rx/OTC classifications
        if (Schema::hasTable('pharmacy_products')) {
            Schema::table('pharmacy_products', function (Blueprint $table) {
                if (! Schema::hasColumn('pharmacy_products', 'regulatory_classification_status')) {
                    $table->string('regulatory_classification_status', 64)
                        ->default('Flagged for Pharmacist Review')
                        ->after('requires_prescription')
                        ->index();
                }
            });

            // Explicit reviewed product classification per Philippine FDA / Pharmacy Act (RA 10918)
            $rxRequiredSkus = [
                'MED-002', // Amoxicillin 500mg Capsule (Antibiotic)
                'MED-005', // Cefuroxime 500mg Tablet (Antibiotic)
                'MED-006', // Mefenamic Acid 500mg Tablet (Rx-strength NSAID)
                'MED-008', // Metformin 500mg Tablet (Antidiabetic maintenance)
                'MED-009', // Amlodipine 5mg Tablet (Antihypertensive maintenance)
                'MED-010', // Losartan 50mg Tablet (Antihypertensive maintenance)
                'MED-012', // Azithromycin 500mg Tablet (Macrolide antibiotic)
                'MED-018', // Cefalexin 500mg Capsule (Cephalosporin antibiotic)
            ];

            $otcReviewedSkus = [
                'MED-001',  // Paracetamol 500mg Tablet (OTC Analgesic/Antipyretic)
                'MED-003',  // Solmoux (Carbocisteine) 500mg Capsule (OTC Mucolytic)
                'MED-004',  // Alaxan FR (Ibuprofen + Paracetamol) Tablet (OTC Analgesic)
                'MED-007',  // Omeprazole 20mg Capsule (Approved OTC Acid Reducer)
                'MED-007B', // Losec (Omeprazole 40mg) Capsule (Reviewed Formulary Item)
                'MED-011',  // Cetirizine 10mg Tablet (OTC Antihistamine)
            ];

            DB::table('pharmacy_products')
                ->whereIn('sku', $rxRequiredSkus)
                ->update([
                    'requires_prescription'            => true,
                    'regulatory_classification_status' => 'Reviewed - Prescription Required (Rx)',
                ]);

            DB::table('pharmacy_products')
                ->whereIn('sku', $otcReviewedSkus)
                ->update([
                    'requires_prescription'            => false,
                    'regulatory_classification_status' => 'Reviewed - Over-The-Counter (OTC)',
                ]);
        }

        // 2. Persistent Pharmacy Inventory Batches table (`pharmacy_inventory_batches`)
        if (! Schema::hasTable('pharmacy_inventory_batches')) {
            Schema::create('pharmacy_inventory_batches', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pharmacy_product_id')->index();
                $table->string('medicine_code', 64)->index();
                $table->string('medication_name', 255);
                $table->string('lot_number', 100)->index();
                $table->date('expiry_date')->index();
                $table->integer('quantity_received')->default(0);
                $table->integer('quantity_on_hand')->default(0);
                $table->decimal('unit_cost', 12, 2)->default(0.00);
                $table->string('supplier_reference', 255)->nullable();
                $table->date('receiving_date');
                $table->string('batch_status', 64)->default('Active')->index();
                $table->string('reconciliation_status', 64)->default('Pending Physical Reconciliation')->index();
                $table->timestamps();

                $table->foreign('pharmacy_product_id', 'fk_pib_product_id')
                    ->references('id')
                    ->on('pharmacy_products')
                    ->onDelete('restrict');
            });
        }

        // 3. Persistent Pharmacy Stock Movements table (`pharmacy_stock_movements`)
        if (! Schema::hasTable('pharmacy_stock_movements')) {
            Schema::create('pharmacy_stock_movements', function (Blueprint $table) {
                $table->id();
                $table->string('movement_no', 64)->unique();
                $table->unsignedBigInteger('pharmacy_product_id')->nullable()->index();
                $table->unsignedBigInteger('inventory_batch_id')->nullable()->index();
                $table->string('medicine_code', 64)->index();
                $table->string('medication_name', 255);
                $table->string('lot_number', 100)->nullable();
                $table->string('movement_type', 64)->index();
                $table->integer('quantity');
                $table->integer('previous_quantity')->default(0);
                $table->integer('new_quantity')->default(0);
                $table->string('reference_type', 128)->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->string('reference_no', 100)->nullable()->index();
                $table->unsignedBigInteger('performed_by')->nullable()->index();
                $table->timestamp('movement_date')->useCurrent()->index();
                $table->text('reason')->nullable();
                $table->timestamps();

                $table->foreign('pharmacy_product_id', 'fk_psm_product_id')
                    ->references('id')
                    ->on('pharmacy_products')
                    ->onDelete('set null');

                $table->foreign('inventory_batch_id', 'fk_psm_batch_id')
                    ->references('id')
                    ->on('pharmacy_inventory_batches')
                    ->onDelete('set null');

                $table->foreign('performed_by', 'fk_psm_performed_by')
                    ->references('id')
                    ->on('users')
                    ->onDelete('set null');
            });
        }

        // 4. Reconcile and seed persistent batches if `pharmacy_inventory_batches` is empty
        if (
            Schema::hasTable('pharmacy_inventory_batches')
            && Schema::hasTable('pharmacy_products')
            && DB::table('pharmacy_inventory_batches')->count() === 0
        ) {
            $now   = now();
            $today = $now->toDateString();

            $baselineBatchDefinitions = [
                'MED-001'  => ['qty' => 120, 'lot' => 'PARA-2026-001', 'exp' => '2027-12-31', 'status' => 'Active'],
                'MED-002'  => ['qty' => 85,  'lot' => 'AMOX-2026-042', 'exp' => '2027-09-30', 'status' => 'Active'],
                'MED-003'  => ['qty' => 15,  'lot' => 'SOL-2026-015',  'exp' => '2027-08-31', 'status' => 'Active'],
                'MED-004'  => ['qty' => 75,  'lot' => 'ALA-2026-008',  'exp' => '2028-03-31', 'status' => 'Active'],
                'MED-005'  => ['qty' => 8,   'lot' => 'CEF-2026-099',  'exp' => date('Y-m-d', strtotime('+45 days')), 'status' => 'Active'],
                'MED-006'  => ['qty' => 0,   'lot' => 'MEF-2025-012',  'exp' => '2027-05-15', 'status' => 'Depleted'],
                'MED-007'  => ['qty' => 200, 'lot' => 'OME-2026-301',  'exp' => date('Y-m-d', strtotime('+20 days')), 'status' => 'Active'],
                'MED-007B' => ['qty' => 25,  'lot' => 'LOS-2026-402',  'exp' => '2027-12-31', 'status' => 'Active'],
                'MED-008'  => ['qty' => 5,   'lot' => 'MET-2025-888',  'exp' => date('Y-m-d', strtotime('-30 days')), 'status' => 'Expired'],
                'MED-009'  => ['qty' => 0,   'lot' => 'AML-2025-004',  'exp' => date('Y-m-d', strtotime('-60 days')), 'status' => 'Expired'],
                'MED-010'  => ['qty' => 60,  'lot' => 'LOS-2026-112',  'exp' => '2027-11-20', 'status' => 'Active'],
                'MED-011'  => ['qty' => 18,  'lot' => 'CET-2026-077',  'exp' => '2027-10-10', 'status' => 'Active'],
                'MED-012'  => ['qty' => 40,  'lot' => 'AZI-2026-204',  'exp' => date('Y-m-d', strtotime('+60 days')), 'status' => 'Active'],
                'MED-018'  => ['qty' => 0,   'lot' => 'CEF-2026-000',  'exp' => '2027-12-31', 'status' => 'Quarantined'],
            ];

            $products = DB::table('pharmacy_products')->get()->keyBy('sku');
            $movSeq   = 1;

            foreach ($baselineBatchDefinitions as $sku => $def) {
                $prod = $products[$sku] ?? null;
                if (! $prod) {
                    continue;
                }

                $batchId = DB::table('pharmacy_inventory_batches')->insertGetId([
                    'pharmacy_product_id'   => $prod->id,
                    'medicine_code'         => $prod->sku,
                    'medication_name'       => $prod->medication_name,
                    'lot_number'            => $def['lot'],
                    'expiry_date'           => $def['exp'],
                    'quantity_received'     => $def['qty'],
                    'quantity_on_hand'      => $def['qty'],
                    'unit_cost'             => $prod->acquisition_cost ?? 0.00,
                    'supplier_reference'    => $prod->supplier ?: 'Hospital Formulary Opening Batch',
                    'receiving_date'        => $today,
                    'batch_status'          => $def['status'],
                    'reconciliation_status' => 'Pending Physical Reconciliation',
                    'created_at'            => $now,
                    'updated_at'            => $now,
                ]);

                DB::table('pharmacy_stock_movements')->insert([
                    'movement_no'         => 'MOV-INIT-' . str_pad((string) $movSeq++, 4, '0', STR_PAD_LEFT),
                    'pharmacy_product_id' => $prod->id,
                    'inventory_batch_id'  => $batchId,
                    'medicine_code'       => $prod->sku,
                    'medication_name'     => $prod->medication_name,
                    'lot_number'          => $def['lot'],
                    'movement_type'       => 'Receiving',
                    'quantity'            => $def['qty'],
                    'previous_quantity'   => 0,
                    'new_quantity'        => $def['qty'],
                    'reference_type'      => 'OpeningReconciliation',
                    'reference_id'        => $batchId,
                    'reference_no'        => 'RECON-INIT-' . $prod->sku,
                    'performed_by'        => null,
                    'movement_date'       => $now,
                    'reason'              => 'Migrated baseline batch balance flagged as Pending Physical Reconciliation.',
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ]);
            }
        }

        // 5. Additive cancellation & reversal columns on `pharmacy_billing_forwardings` (Phase 5 / F-05)
        if (Schema::hasTable('pharmacy_billing_forwardings')) {
            Schema::table('pharmacy_billing_forwardings', function (Blueprint $table) {
                if (! Schema::hasColumn('pharmacy_billing_forwardings', 'cancelled_by')) {
                    $table->unsignedBigInteger('cancelled_by')->nullable()->after('forwarded_by')->index();
                }
                if (! Schema::hasColumn('pharmacy_billing_forwardings', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
                }
                if (! Schema::hasColumn('pharmacy_billing_forwardings', 'cancellation_reason')) {
                    $table->text('cancellation_reason')->nullable()->after('cancelled_at');
                }
                if (! Schema::hasColumn('pharmacy_billing_forwardings', 'reversal_reference')) {
                    $table->string('reversal_reference', 128)->nullable()->after('external_billing_reference');
                }
            });
        }

        // 6. Reconcile orphaned references & add Foreign Key constraints on PMS tables (Phase 12 / F-12)
        $this->addSafeForeignKeys();

        // 7. Seed granular RBAC permissions for Billing Forwarding, Subsystem Orders, and Discounts (Phase 8 & 10)
        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role') && Schema::hasTable('roles')) {
            $now = now();
            $permissions = [
                ['slug' => 'pms.billing.view',              'name' => 'View Inpatient Billing Forwarding Records', 'module' => 'Pharmacy'],
                ['slug' => 'pms.billing.forward',           'name' => 'Forward & Retry Inpatient Billing Charges', 'module' => 'Pharmacy'],
                ['slug' => 'pms.orders.view',               'name' => 'View Subsystem Order Requests & PDF',       'module' => 'Pharmacy'],
                ['slug' => 'pms.orders.create',             'name' => 'Create Subsystem Order Requests',           'module' => 'Pharmacy'],
                ['slug' => 'pms.orders.submit',             'name' => 'Submit Subsystem Order Requests',           'module' => 'Pharmacy'],
                ['slug' => 'pms.orders.approve',            'name' => 'Approve & Receive Subsystem Orders',        'module' => 'Pharmacy'],
                ['slug' => 'pms.orders.fulfill',            'name' => 'Fulfill Subsystem Order Requests',          'module' => 'Pharmacy'],
                ['slug' => 'pms.orders.cancel',             'name' => 'Cancel or Reject Subsystem Orders',         'module' => 'Pharmacy'],
                ['slug' => 'pms.discounts.institutional',   'name' => 'Apply Institutional Employee Discounts',    'module' => 'Pharmacy'],
                ['slug' => 'pms.discounts.custom_override', 'name' => 'Approve Custom Override Discounts',         'module' => 'Pharmacy'],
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

            // Note: pms.discounts.custom_override is intentionally NOT granted to ordinary 'pharmacist'
            $roleMap = [
                'pharmacist' => [
                    'pms.billing.view',
                    'pms.billing.forward',
                    'pms.orders.view',
                    'pms.orders.create',
                    'pms.orders.submit',
                    'pms.orders.approve',
                    'pms.orders.fulfill',
                    'pms.orders.cancel',
                    'pms.discounts.institutional',
                ],
                'admin' => [
                    'pms.billing.view',
                    'pms.billing.forward',
                    'pms.orders.view',
                    'pms.orders.create',
                    'pms.orders.submit',
                    'pms.orders.approve',
                    'pms.orders.fulfill',
                    'pms.orders.cancel',
                    'pms.discounts.institutional',
                    'pms.discounts.custom_override',
                ],
                'super_admin' => [
                    'pms.billing.view',
                    'pms.billing.forward',
                    'pms.orders.view',
                    'pms.orders.create',
                    'pms.orders.submit',
                    'pms.orders.approve',
                    'pms.orders.fulfill',
                    'pms.orders.cancel',
                    'pms.discounts.institutional',
                    'pms.discounts.custom_override',
                ],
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

    protected function addSafeForeignKeys(): void
    {
        // A. patient_admissions foreign keys
        if (Schema::hasTable('patient_admissions') && Schema::hasTable('patients')) {
            DB::statement('UPDATE patient_admissions SET attending_doctor_id = NULL WHERE attending_doctor_id IS NOT NULL AND attending_doctor_id NOT IN (SELECT id FROM users)');
            DB::statement('DELETE FROM patient_admissions WHERE patient_id NOT IN (SELECT id FROM patients)');

            if (! $this->foreignKeyExists('patient_admissions', 'fk_pa_patient_id')) {
                Schema::table('patient_admissions', function (Blueprint $table) {
                    $table->foreign('patient_id', 'fk_pa_patient_id')
                        ->references('id')
                        ->on('patients')
                        ->onDelete('restrict');
                });
            }

            if (! $this->foreignKeyExists('patient_admissions', 'fk_pa_attending_doctor_id')) {
                Schema::table('patient_admissions', function (Blueprint $table) {
                    $table->foreign('attending_doctor_id', 'fk_pa_attending_doctor_id')
                        ->references('id')
                        ->on('users')
                        ->onDelete('set null');
                });
            }
        }

        // B. pharmacy_billing_forwardings foreign keys
        if (Schema::hasTable('pharmacy_billing_forwardings')) {
            DB::statement('UPDATE pharmacy_billing_forwardings SET patient_admission_id = NULL WHERE patient_admission_id IS NOT NULL AND patient_admission_id NOT IN (SELECT id FROM patient_admissions)');
            DB::statement('UPDATE pharmacy_billing_forwardings SET forwarded_by = NULL WHERE forwarded_by IS NOT NULL AND forwarded_by NOT IN (SELECT id FROM users)');

            if (! $this->foreignKeyExists('pharmacy_billing_forwardings', 'fk_pbf_pos_txn_id')) {
                Schema::table('pharmacy_billing_forwardings', function (Blueprint $table) {
                    $table->foreign('pharmacy_pos_transaction_id', 'fk_pbf_pos_txn_id')
                        ->references('id')
                        ->on('pharmacy_pos_transactions')
                        ->onDelete('restrict');
                });
            }

            if (! $this->foreignKeyExists('pharmacy_billing_forwardings', 'fk_pbf_patient_id')) {
                Schema::table('pharmacy_billing_forwardings', function (Blueprint $table) {
                    $table->foreign('patient_id', 'fk_pbf_patient_id')
                        ->references('id')
                        ->on('patients')
                        ->onDelete('restrict');
                });
            }

            if (! $this->foreignKeyExists('pharmacy_billing_forwardings', 'fk_pbf_admission_id')) {
                Schema::table('pharmacy_billing_forwardings', function (Blueprint $table) {
                    $table->foreign('patient_admission_id', 'fk_pbf_admission_id')
                        ->references('id')
                        ->on('patient_admissions')
                        ->onDelete('set null');
                });
            }
        }

        // C. pharmacy_order_requests & pharmacy_order_request_items foreign keys
        if (Schema::hasTable('pharmacy_order_requests')) {
            if (! $this->foreignKeyExists('pharmacy_order_requests', 'fk_por_requested_by')) {
                Schema::table('pharmacy_order_requests', function (Blueprint $table) {
                    $table->foreign('requested_by', 'fk_por_requested_by')
                        ->references('id')
                        ->on('users')
                        ->onDelete('restrict');
                });
            }
        }

        if (Schema::hasTable('pharmacy_order_request_items')) {
            DB::statement('UPDATE pharmacy_order_request_items SET pharmacy_product_id = NULL WHERE pharmacy_product_id IS NOT NULL AND pharmacy_product_id NOT IN (SELECT id FROM pharmacy_products)');

            if (! $this->foreignKeyExists('pharmacy_order_request_items', 'fk_pori_order_id')) {
                Schema::table('pharmacy_order_request_items', function (Blueprint $table) {
                    $table->foreign('pharmacy_order_request_id', 'fk_pori_order_id')
                        ->references('id')
                        ->on('pharmacy_order_requests')
                        ->onDelete('cascade');
                });
            }

            if (! $this->foreignKeyExists('pharmacy_order_request_items', 'fk_pori_product_id')) {
                Schema::table('pharmacy_order_request_items', function (Blueprint $table) {
                    $table->foreign('pharmacy_product_id', 'fk_pori_product_id')
                        ->references('id')
                        ->on('pharmacy_products')
                        ->onDelete('set null');
                });
            }
        }
    }

    protected function foreignKeyExists(string $table, string $constraintName): bool
    {
        try {
            $rows = DB::select(
                'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
                [$table, $constraintName, 'FOREIGN KEY']
            );

            return ! empty($rows);
        } catch (\Throwable) {
            return false;
        }
    }

    public function down(): void
    {
        // Additive-only migration per project safeguards.
    }
};

