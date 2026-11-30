<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Centralized Pharmacy Product Catalog (`pharmacy_products`)
        if (! Schema::hasTable('pharmacy_products')) {
            Schema::create('pharmacy_products', function (Blueprint $table) {
                $table->id();
                // Product Identification
                $table->string('sku', 64)->unique();
                $table->string('medication_name', 255)->index();
                $table->string('generic_name', 255)->index();
                $table->string('brand_name', 255)->nullable();
                $table->string('category', 100)->default('Default')->index();
                $table->string('barcode', 100)->nullable()->unique();
                $table->string('manufacturer', 255)->nullable();
                $table->string('supplier', 255)->nullable();
                $table->string('fda_registration_no', 128)->nullable()->index();
                $table->string('fda_verification_status', 64)->default('Unverified')->index();
                $table->string('fda_verification_ref', 255)->nullable();
                $table->unsignedBigInteger('fda_verified_by')->nullable();
                $table->timestamp('fda_verified_at')->nullable();

                // Medication Information
                $table->string('strength', 100)->nullable();
                $table->string('dosage_form', 100)->default('Tablet');
                $table->string('route_of_administration', 100)->default('Oral');
                $table->string('unit', 50)->default('tablet');
                $table->string('packaging_type', 100)->default('Blister Pack / Box');
                $table->string('pack_size', 100)->default('100s');
                $table->text('description')->nullable();

                // Storage and Inventory Configuration (Does NOT hold live stock quantity)
                $table->string('storage_requirements', 255)->default('Store at temperatures not exceeding 30°C');
                $table->integer('min_stock_level')->default(10);
                $table->integer('reorder_level')->default(20);
                $table->string('stock_tracking_unit', 50)->default('unit');
                $table->boolean('requires_batch_tracking')->default(true);
                $table->boolean('requires_expiration_tracking')->default(true);

                // Pricing Configuration
                $table->decimal('acquisition_cost', 12, 2)->default(0.00);
                $table->decimal('proposed_selling_price', 12, 2)->nullable();
                $table->decimal('approved_selling_price', 12, 2)->default(0.00);
                $table->date('price_effective_date')->nullable();
                $table->string('pricing_status', 64)->default('Approved')->index();

                // Product Lifecycle Status: Draft, Pending Verification, Pending Approval, Active, Inactive / Discontinued
                $table->string('status', 64)->default('Draft')->index();
                $table->boolean('is_base_catalog')->default(false);

                // Audit & Lifecycle Actors
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('verified_by')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->unsignedBigInteger('activated_by')->nullable();
                $table->timestamp('activated_at')->nullable();
                $table->unsignedBigInteger('deactivated_by')->nullable();
                $table->timestamp('deactivated_at')->nullable();
                $table->text('deactivation_reason')->nullable();
                $table->timestamps();
            });
        }

        // 2. Price Adjustment Requests & Paper Approval / System Implementation Workflow (`pharmacy_price_adjustments`)
        if (! Schema::hasTable('pharmacy_price_adjustments')) {
            Schema::create('pharmacy_price_adjustments', function (Blueprint $table) {
                $table->id();
                $table->string('request_no', 64)->unique();
                $table->unsignedBigInteger('pharmacy_product_id')->index();

                // Step 1: Request details
                $table->decimal('current_acquisition_cost', 12, 2)->default(0.00);
                $table->decimal('proposed_acquisition_cost', 12, 2)->default(0.00);
                $table->decimal('current_selling_price', 12, 2)->default(0.00);
                $table->decimal('proposed_selling_price', 12, 2)->default(0.00);
                $table->decimal('price_difference', 12, 2)->default(0.00);
                $table->decimal('percentage_change', 8, 2)->default(0.00);
                $table->text('reason');
                $table->string('supporting_document_ref', 255)->nullable();
                $table->date('requested_effective_date');
                $table->unsignedBigInteger('requested_by')->index();
                $table->timestamp('requested_at')->nullable();

                // Step 2: Paper Approval details
                $table->string('approval_reference_no', 128)->nullable()->index();
                $table->string('approver_name', 255)->nullable();
                $table->string('approver_position', 255)->nullable();
                $table->date('approval_date')->nullable();
                $table->string('approval_document_ref', 255)->nullable();
                $table->text('approval_remarks')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();

                // Step 3 & 4: System Implementation (Super Admin) & Effective Date
                $table->date('effective_date')->nullable()->index();
                $table->unsignedBigInteger('implemented_by')->nullable();
                $table->timestamp('implemented_at')->nullable();
                $table->text('implementation_remarks')->nullable();

                // Status: Draft, Pending Approval, Approved, Scheduled, Active, Rejected, Superseded
                $table->string('status', 64)->default('Pending Approval')->index();
                $table->timestamps();
            });
        }

        // 3. Immutable Price Change History (`pharmacy_price_histories`)
        if (! Schema::hasTable('pharmacy_price_histories')) {
            Schema::create('pharmacy_price_histories', function (Blueprint $table) {
                $table->id();
                $table->string('change_ref_no', 64)->unique();
                $table->unsignedBigInteger('pharmacy_product_id')->index();
                $table->unsignedBigInteger('pharmacy_price_adjustment_id')->nullable()->index();
                $table->string('product_name', 255);
                $table->string('sku', 64)->index();
                $table->decimal('previous_acquisition_cost', 12, 2)->default(0.00);
                $table->decimal('new_acquisition_cost', 12, 2)->default(0.00);
                $table->decimal('previous_selling_price', 12, 2)->default(0.00);
                $table->decimal('new_selling_price', 12, 2)->default(0.00);
                $table->decimal('price_difference', 12, 2)->default(0.00);
                $table->decimal('percentage_change', 8, 2)->default(0.00);
                $table->text('change_reason');
                $table->string('approval_reference', 128)->nullable();
                $table->string('approved_by_name', 255)->nullable();
                $table->string('approved_by_position', 255)->nullable();
                $table->unsignedBigInteger('approved_by_user_id')->nullable();
                $table->unsignedBigInteger('implemented_by_user_id')->nullable();
                $table->date('approval_date')->nullable();
                $table->date('effective_date')->index();
                $table->string('change_status', 64)->default('Active')->index();
                $table->timestamps();
            });
        }

        // 4. Seed baseline catalog products (if empty) so existing POS & Inventory items are represented in the catalog
        if (Schema::hasTable('pharmacy_products') && DB::table('pharmacy_products')->count() === 0) {
            $now = now();
            $today = now()->toDateString();
            $baseProducts = [
                [
                    'sku' => 'MED-001', 'medication_name' => 'Paracetamol 500mg Tablet', 'generic_name' => 'Paracetamol',
                    'brand_name' => 'Biogesic', 'category' => 'Best Seller', 'barcode' => '4800016000010',
                    'manufacturer' => 'Unilab Inc.', 'supplier' => 'Unilab Institutional Healthcare',
                    'fda_registration_no' => 'DRP-1001-01', 'fda_verification_status' => 'Verified (Manual Portal Check)',
                    'fda_verification_ref' => 'https://verification.fda.gov.ph/ (DRP-1001-01)',
                    'strength' => '500mg', 'dosage_form' => 'Tablet', 'route_of_administration' => 'Oral', 'unit' => 'tablet',
                    'acquisition_cost' => 5.20, 'approved_selling_price' => 8.50, 'reorder_level' => 20,
                ],
                [
                    'sku' => 'MED-002', 'medication_name' => 'Amoxicillin 500mg Capsule', 'generic_name' => 'Amoxicillin Trihydrate',
                    'brand_name' => 'Amoxil', 'category' => 'Best Seller', 'barcode' => '4800016000027',
                    'manufacturer' => 'GlaxoSmithKline', 'supplier' => 'Zuellig Pharma Corporation',
                    'fda_registration_no' => 'DRP-1002-02', 'fda_verification_status' => 'Verified (Manual Portal Check)',
                    'fda_verification_ref' => 'https://verification.fda.gov.ph/ (DRP-1002-02)',
                    'strength' => '500mg', 'dosage_form' => 'Capsule', 'route_of_administration' => 'Oral', 'unit' => 'capsule',
                    'acquisition_cost' => 11.50, 'approved_selling_price' => 18.00, 'reorder_level' => 20,
                ],
                [
                    'sku' => 'MED-003', 'medication_name' => 'Solmoux 500mg Capsule', 'generic_name' => 'Carbocisteine',
                    'brand_name' => 'Solmux', 'category' => 'Cough & Cold', 'barcode' => '4800016000034',
                    'manufacturer' => 'Unilab Inc.', 'supplier' => 'Unilab Institutional Healthcare',
                    'fda_registration_no' => 'DRP-1003-03', 'fda_verification_status' => 'Verified (Manual Portal Check)',
                    'fda_verification_ref' => 'https://verification.fda.gov.ph/ (DRP-1003-03)',
                    'strength' => '500mg', 'dosage_form' => 'Capsule', 'route_of_administration' => 'Oral', 'unit' => 'capsule',
                    'acquisition_cost' => 9.25, 'approved_selling_price' => 14.50, 'reorder_level' => 20,
                ],
                [
                    'sku' => 'MED-004', 'medication_name' => 'Alaxan FR Tablet', 'generic_name' => 'Ibuprofen + Paracetamol',
                    'brand_name' => 'Alaxan FR', 'category' => 'Best Seller', 'barcode' => '4800016000041',
                    'manufacturer' => 'Unilab Inc.', 'supplier' => 'Unilab Institutional Healthcare',
                    'fda_registration_no' => 'DRP-1004-04', 'fda_verification_status' => 'Verified (Manual Portal Check)',
                    'fda_verification_ref' => 'https://verification.fda.gov.ph/ (DRP-1004-04)',
                    'strength' => '200mg/325mg', 'dosage_form' => 'Tablet', 'route_of_administration' => 'Oral', 'unit' => 'tablet',
                    'acquisition_cost' => 7.80, 'approved_selling_price' => 12.00, 'reorder_level' => 20,
                ],
                [
                    'sku' => 'MED-005', 'medication_name' => 'Cefuroxime 500mg Tablet', 'generic_name' => 'Cefuroxime Axetil',
                    'brand_name' => 'Zinnat', 'category' => 'Others / Special', 'barcode' => '4800016000058',
                    'manufacturer' => 'GlaxoSmithKline', 'supplier' => 'Zuellig Pharma Corporation',
                    'fda_registration_no' => 'DRP-1005-05', 'fda_verification_status' => 'Verified (Manual Portal Check)',
                    'fda_verification_ref' => 'https://verification.fda.gov.ph/ (DRP-1005-05)',
                    'strength' => '500mg', 'dosage_form' => 'Tablet', 'route_of_administration' => 'Oral', 'unit' => 'tablet',
                    'acquisition_cost' => 45.00, 'approved_selling_price' => 65.00, 'reorder_level' => 20,
                ],
                [
                    'sku' => 'MED-006', 'medication_name' => 'Mefenamic Acid 500mg Tablet', 'generic_name' => 'Mefenamic Acid',
                    'brand_name' => 'Ponstan', 'category' => 'Default', 'barcode' => '4800016000065',
                    'manufacturer' => 'Pfizer Inc.', 'supplier' => 'MetroMed Pharma Distribution Inc.',
                    'fda_registration_no' => 'DRP-1006-06', 'fda_verification_status' => 'Verified (Manual Portal Check)',
                    'fda_verification_ref' => 'https://verification.fda.gov.ph/ (DRP-1006-06)',
                    'strength' => '500mg', 'dosage_form' => 'Tablet', 'route_of_administration' => 'Oral', 'unit' => 'tablet',
                    'acquisition_cost' => 9.80, 'approved_selling_price' => 15.00, 'reorder_level' => 20,
                ],
                [
                    'sku' => 'MED-007', 'medication_name' => 'Omeprazole 20mg Capsule', 'generic_name' => 'Omeprazole',
                    'brand_name' => 'Losec', 'category' => 'Gastro / Stomach', 'barcode' => '4800016000072',
                    'manufacturer' => 'AstraZeneca', 'supplier' => 'Zuellig Pharma Corporation',
                    'fda_registration_no' => 'DRP-1007-07', 'fda_verification_status' => 'Verified (Manual Portal Check)',
                    'fda_verification_ref' => 'https://verification.fda.gov.ph/ (DRP-1007-07)',
                    'strength' => '20mg', 'dosage_form' => 'Capsule', 'route_of_administration' => 'Oral', 'unit' => 'capsule',
                    'acquisition_cost' => 14.50, 'approved_selling_price' => 22.00, 'reorder_level' => 20,
                ],
                [
                    'sku' => 'MED-007B', 'medication_name' => 'Losec (Omeprazole 40mg)', 'generic_name' => 'Omeprazole',
                    'brand_name' => 'Losec', 'category' => 'Gastro / Stomach', 'barcode' => '4800016000073',
                    'manufacturer' => 'AstraZeneca', 'supplier' => 'Zuellig Pharma Corporation',
                    'fda_registration_no' => 'DRP-1007-07B', 'fda_verification_status' => 'Verified (Manual Portal Check)',
                    'fda_verification_ref' => 'https://verification.fda.gov.ph/ (DRP-1007-07B)',
                    'strength' => '40mg', 'dosage_form' => 'Capsule', 'route_of_administration' => 'Oral', 'unit' => 'capsule',
                    'acquisition_cost' => 38.00, 'approved_selling_price' => 55.00, 'reorder_level' => 10,
                ],
                [
                    'sku' => 'MED-008', 'medication_name' => 'Metformin 500mg Tablet', 'generic_name' => 'Metformin HCl',
                    'brand_name' => 'Glucophage', 'category' => 'Default', 'barcode' => '4800016000089',
                    'manufacturer' => 'Merck Inc.', 'supplier' => 'MetroMed Pharma Distribution Inc.',
                    'fda_registration_no' => 'DRP-1008-08', 'fda_verification_status' => 'Verified (Manual Portal Check)',
                    'fda_verification_ref' => 'https://verification.fda.gov.ph/ (DRP-1008-08)',
                    'strength' => '500mg', 'dosage_form' => 'Tablet', 'route_of_administration' => 'Oral', 'unit' => 'tablet',
                    'acquisition_cost' => 5.60, 'approved_selling_price' => 9.00, 'reorder_level' => 20,
                ],
                [
                    'sku' => 'MED-009', 'medication_name' => 'Amlodipine 5mg Tablet', 'generic_name' => 'Amlodipine Besylate',
                    'brand_name' => 'Norvasc', 'category' => 'Others / Special', 'barcode' => '4800016000096',
                    'manufacturer' => 'Pfizer Inc.', 'supplier' => 'Zuellig Pharma Corporation',
                    'fda_registration_no' => 'DRP-1009-09', 'fda_verification_status' => 'Verified (Manual Portal Check)',
                    'fda_verification_ref' => 'https://verification.fda.gov.ph/ (DRP-1009-09)',
                    'strength' => '5mg', 'dosage_form' => 'Tablet', 'route_of_administration' => 'Oral', 'unit' => 'tablet',
                    'acquisition_cost' => 7.20, 'approved_selling_price' => 11.50, 'reorder_level' => 20,
                ],
                [
                    'sku' => 'MED-010', 'medication_name' => 'Losartan 50mg Tablet', 'generic_name' => 'Losartan Potassium',
                    'brand_name' => 'Cozaar', 'category' => 'Vitamins & Supplements', 'barcode' => '4800016000102',
                    'manufacturer' => 'MSD Pharma', 'supplier' => 'MetroMed Pharma Distribution Inc.',
                    'fda_registration_no' => 'DRP-1010-10', 'fda_verification_status' => 'Verified (Manual Portal Check)',
                    'fda_verification_ref' => 'https://verification.fda.gov.ph/ (DRP-1010-10)',
                    'strength' => '50mg', 'dosage_form' => 'Tablet', 'route_of_administration' => 'Oral', 'unit' => 'tablet',
                    'acquisition_cost' => 10.40, 'approved_selling_price' => 16.00, 'reorder_level' => 20,
                ],
                [
                    'sku' => 'MED-011', 'medication_name' => 'Cetirizine 10mg Tablet', 'generic_name' => 'Cetirizine Dihydrochloride',
                    'brand_name' => 'Virlix', 'category' => 'Allergy', 'barcode' => '4800016000119',
                    'manufacturer' => 'GlaxoSmithKline', 'supplier' => 'Zuellig Pharma Corporation',
                    'fda_registration_no' => 'DRP-1011-11', 'fda_verification_status' => 'Verified (Manual Portal Check)',
                    'fda_verification_ref' => 'https://verification.fda.gov.ph/ (DRP-1011-11)',
                    'strength' => '10mg', 'dosage_form' => 'Tablet', 'route_of_administration' => 'Oral', 'unit' => 'tablet',
                    'acquisition_cost' => 8.10, 'approved_selling_price' => 12.75, 'reorder_level' => 20,
                ],
                [
                    'sku' => 'MED-012', 'medication_name' => 'Azithromycin 500mg Tablet', 'generic_name' => 'Azithromycin Dihydrate',
                    'brand_name' => 'Zithromax', 'category' => 'Cough & Cold', 'barcode' => '4800016000126',
                    'manufacturer' => 'Pfizer Inc.', 'supplier' => 'Zuellig Pharma Corporation',
                    'fda_registration_no' => 'DRP-1012-12', 'fda_verification_status' => 'Verified (Manual Portal Check)',
                    'fda_verification_ref' => 'https://verification.fda.gov.ph/ (DRP-1012-12)',
                    'strength' => '500mg', 'dosage_form' => 'Tablet', 'route_of_administration' => 'Oral', 'unit' => 'tablet',
                    'acquisition_cost' => 58.00, 'approved_selling_price' => 85.00, 'reorder_level' => 20,
                ],
                [
                    'sku' => 'MED-018', 'medication_name' => 'Cefalexin 500mg Capsule', 'generic_name' => 'Cefalexin',
                    'brand_name' => 'Cefalexin', 'category' => 'Others / Special', 'barcode' => '4800016000187',
                    'manufacturer' => 'Unilab Inc.', 'supplier' => 'Unilab Institutional Healthcare',
                    'fda_registration_no' => 'DRP-1018-18', 'fda_verification_status' => 'Verified (Manual Portal Check)',
                    'fda_verification_ref' => 'https://verification.fda.gov.ph/ (DRP-1018-18)',
                    'strength' => '500mg', 'dosage_form' => 'Capsule', 'route_of_administration' => 'Oral', 'unit' => 'capsule',
                    'acquisition_cost' => 16.00, 'approved_selling_price' => 25.00, 'reorder_level' => 20,
                ],
            ];

            foreach ($baseProducts as $idx => $bp) {
                $prodId = DB::table('pharmacy_products')->insertGetId(array_merge($bp, [
                    'packaging_type'               => 'Blister Pack / Box (100s)',
                    'pack_size'                    => '100s',
                    'description'                  => 'Standard hospital formulary medication.',
                    'storage_requirements'         => 'Store at temperatures not exceeding 30°C',
                    'min_stock_level'              => 10,
                    'stock_tracking_unit'          => $bp['unit'],
                    'requires_batch_tracking'      => true,
                    'requires_expiration_tracking' => true,
                    'proposed_selling_price'       => $bp['approved_selling_price'],
                    'price_effective_date'         => $today,
                    'pricing_status'               => 'Approved',
                    'status'                       => 'Active',
                    'is_base_catalog'              => true,
                    'activated_at'                 => $now,
                    'created_at'                   => $now,
                    'updated_at'                   => $now,
                ]));

                DB::table('pharmacy_price_histories')->insert([
                    'change_ref_no'             => 'PRC-BASE-' . str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
                    'pharmacy_product_id'       => $prodId,
                    'product_name'              => $bp['medication_name'],
                    'sku'                       => $bp['sku'],
                    'previous_acquisition_cost' => $bp['acquisition_cost'],
                    'new_acquisition_cost'      => $bp['acquisition_cost'],
                    'previous_selling_price'    => $bp['approved_selling_price'],
                    'new_selling_price'         => $bp['approved_selling_price'],
                    'price_difference'          => 0.00,
                    'percentage_change'         => 0.00,
                    'change_reason'             => 'Initial hospital formulary baseline price.',
                    'approval_reference'        => 'FORMULARY-BASE-2026',
                    'approved_by_name'          => 'Hospital Pharmacy & Therapeutics Committee',
                    'approved_by_position'      => 'Formulary Board',
                    'approval_date'             => $today,
                    'effective_date'            => $today,
                    'change_status'             => 'Active',
                    'created_at'                => $now,
                    'updated_at'                => $now,
                ]);
            }
        }

        // 5. Seed Granular Product Catalog & Pricing Permissions
        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role') && Schema::hasTable('roles')) {
            $now = now();
            $permissions = [
                ['slug' => 'pms.products.view',     'name' => 'View Pharmacy Product Catalog',             'module' => 'Pharmacy'],
                ['slug' => 'pms.products.create',   'name' => 'Register New Pharmacy Products',            'module' => 'Pharmacy'],
                ['slug' => 'pms.products.update',   'name' => 'Update Pharmacy Product Information',       'module' => 'Pharmacy'],
                ['slug' => 'pms.products.activate', 'name' => 'Activate or Deactivate Pharmacy Products',  'module' => 'Pharmacy'],
                ['slug' => 'pms.pricing.view',      'name' => 'View Pharmacy Price Management',            'module' => 'Pharmacy'],
                ['slug' => 'pms.pricing.request',   'name' => 'Submit Proposed Price Adjustments',         'module' => 'Pharmacy'],
                ['slug' => 'pms.pricing.approve',   'name' => 'Record Paper Approval for Price Changes',   'module' => 'Pharmacy'],
                ['slug' => 'pms.pricing.implement', 'name' => 'Encode & Implement Approved Price Changes', 'module' => 'Pharmacy'],
                ['slug' => 'pms.pricing.history',   'name' => 'View Pharmacy Price Change History',        'module' => 'Pharmacy'],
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

            // Separation of duties:
            // - Pharmacist: catalog management, price request submission, paper approval recording, price history viewing (NO system price implementation).
            // - Admin: view catalog/pricing/history and record paper approval (NO system price implementation).
            // - Super Admin: view catalog/pricing/history and encode/implement paper-approved prices (`pms.pricing.implement`), NOT financial approval authority (`pms.pricing.approve`).
            $roleMap = [
                'pharmacist' => [
                    'pms.products.view',
                    'pms.products.create',
                    'pms.products.update',
                    'pms.products.activate',
                    'pms.pricing.view',
                    'pms.pricing.request',
                    'pms.pricing.approve',
                    'pms.pricing.history',
                ],
                'admin' => [
                    'pms.products.view',
                    'pms.pricing.view',
                    'pms.pricing.approve',
                    'pms.pricing.history',
                ],
                'super_admin' => [
                    'pms.products.view',
                    'pms.pricing.view',
                    'pms.pricing.implement',
                    'pms.pricing.history',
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

    public function down(): void
    {
        // Additive-only migration per project constraints; no destructive operations.
    }
};

