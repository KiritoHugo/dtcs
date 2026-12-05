<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Additive pricing & surcharge columns on lab_tests
        Schema::table('lab_tests', function (Blueprint $table) {
            if (! Schema::hasColumn('lab_tests', 'stat_surcharge')) {
                $table->decimal('stat_surcharge', 10, 2)->default(0.00)->after('price');
            }
            if (! Schema::hasColumn('lab_tests', 'emergency_surcharge')) {
                $table->decimal('emergency_surcharge', 10, 2)->default(0.00)->after('stat_surcharge');
            }
            if (! Schema::hasColumn('lab_tests', 'price_effective_date')) {
                $table->date('price_effective_date')->nullable()->after('emergency_surcharge');
            }
        });

        // 2. Additive RIS procedure & surcharge columns on catalog_services
        if (Schema::hasTable('catalog_services')) {
            Schema::table('catalog_services', function (Blueprint $table) {
                if (! Schema::hasColumn('catalog_services', 'modality')) {
                    $table->string('modality', 60)->nullable()->after('category');
                }
                if (! Schema::hasColumn('catalog_services', 'default_body_part')) {
                    $table->string('default_body_part', 150)->nullable()->after('modality');
                }
                if (! Schema::hasColumn('catalog_services', 'covered_regions')) {
                    $table->string('covered_regions', 255)->nullable()->after('default_body_part');
                }
                if (! Schema::hasColumn('catalog_services', 'preparation_notes')) {
                    $table->text('preparation_notes')->nullable()->after('covered_regions');
                }
                if (! Schema::hasColumn('catalog_services', 'stat_surcharge')) {
                    $table->decimal('stat_surcharge', 10, 2)->default(0.00)->after('base_price');
                }
                if (! Schema::hasColumn('catalog_services', 'emergency_surcharge')) {
                    $table->decimal('emergency_surcharge', 10, 2)->default(0.00)->after('stat_surcharge');
                }
            });

            // Seed default active RIS procedures ONLY if none exist yet (never overwrite production rows)
            if (DB::table('catalog_services')->where('module', 'RIS')->count() === 0) {
                $today = now()->toDateString();
                $now = now();
                $defaults = [
                    [
                        'code'                => 'RAD-CXR',
                        'name'                => 'Chest X-Ray (PA / Lateral)',
                        'module'              => 'RIS',
                        'category'            => 'General Radiography',
                        'modality'            => 'X-Ray',
                        'default_body_part'   => 'Chest PA/Lateral',
                        'covered_regions'     => 'Chest PA/Lateral, Extremities, Spine, Abdomen',
                        'preparation_notes'   => 'Remove metallic objects; confirm pregnancy status if applicable.',
                        'description'         => 'Digital diagnostic chest radiography.',
                        'base_price'          => 500.00,
                        'stat_surcharge'      => 150.00,
                        'emergency_surcharge' => 250.00,
                        'status'              => 'active',
                        'effective_from'      => $today,
                        'version'             => 1,
                        'created_at'          => $now,
                        'updated_at'          => $now,
                    ],
                    [
                        'code'                => 'RAD-CT',
                        'name'                => 'CT Scan (Plain / Contrast)',
                        'module'              => 'RIS',
                        'category'            => 'Computed Tomography',
                        'modality'            => 'CT Scan',
                        'default_body_part'   => 'Head / Chest / Abdomen',
                        'covered_regions'     => 'Head, Chest, Abdomen/Pelvis, Contrast/Non-Contrast',
                        'preparation_notes'   => 'Verify renal function (creatinine) & allergy history for contrast studies.',
                        'description'         => 'Cross-sectional computed tomography imaging.',
                        'base_price'          => 6500.00,
                        'stat_surcharge'      => 1000.00,
                        'emergency_surcharge' => 1500.00,
                        'status'              => 'active',
                        'effective_from'      => $today,
                        'version'             => 1,
                        'created_at'          => $now,
                        'updated_at'          => $now,
                    ],
                    [
                        'code'                => 'RAD-US',
                        'name'                => 'Diagnostic Ultrasound',
                        'module'              => 'RIS',
                        'category'            => 'Ultrasonography',
                        'modality'            => 'Ultrasound',
                        'default_body_part'   => 'Whole Abdomen',
                        'covered_regions'     => 'Whole Abdomen, KUB, Pelvic, OB, Thyroid, Doppler',
                        'preparation_notes'   => '6–8 hrs fasting for hepatobiliary; full bladder for pelvic/KUB.',
                        'description'         => 'Non-invasive diagnostic sonography.',
                        'base_price'          => 1000.00,
                        'stat_surcharge'      => 250.00,
                        'emergency_surcharge' => 400.00,
                        'status'              => 'active',
                        'effective_from'      => $today,
                        'version'             => 1,
                        'created_at'          => $now,
                        'updated_at'          => $now,
                    ],
                    [
                        'code'                => 'RAD-MRI',
                        'name'                => 'Magnetic Resonance Imaging (MRI)',
                        'module'              => 'RIS',
                        'category'            => 'Magnetic Resonance Imaging',
                        'modality'            => 'MRI',
                        'default_body_part'   => 'Brain / Spine',
                        'covered_regions'     => 'Brain, Spine, Musculoskeletal, Soft Tissue',
                        'preparation_notes'   => 'Complete ferromagnetic / implant safety screening checklist.',
                        'description'         => 'High-resolution multi-planar MRI examination.',
                        'base_price'          => 8500.00,
                        'stat_surcharge'      => 1500.00,
                        'emergency_surcharge' => 2000.00,
                        'status'              => 'active',
                        'effective_from'      => $today,
                        'version'             => 1,
                        'created_at'          => $now,
                        'updated_at'          => $now,
                    ],
                    [
                        'code'                => 'RAD-MAM',
                        'name'                => 'Digital Mammography',
                        'module'              => 'RIS',
                        'category'            => 'Breast Imaging',
                        'modality'            => 'Mammography',
                        'default_body_part'   => 'Bilateral Breast',
                        'covered_regions'     => 'Bilateral / Unilateral Breast Screening & Diagnostic',
                        'preparation_notes'   => 'Avoid deodorant/lotion on day of exam; bring prior films if available.',
                        'description'         => 'Low-dose diagnostic and screening mammography.',
                        'base_price'          => 1800.00,
                        'stat_surcharge'      => 300.00,
                        'emergency_surcharge' => 500.00,
                        'status'              => 'active',
                        'effective_from'      => $today,
                        'version'             => 1,
                        'created_at'          => $now,
                        'updated_at'          => $now,
                    ],
                    [
                        'code'                => 'RAD-FLU',
                        'name'                => 'Real-Time Fluoroscopy',
                        'module'              => 'RIS',
                        'category'            => 'Fluoroscopy',
                        'modality'            => 'Fluoroscopy',
                        'default_body_part'   => 'Upper GI Series',
                        'covered_regions'     => 'Upper GI Series, Barium Enema, Esophagram, Voiding',
                        'preparation_notes'   => 'NPO per contrast study protocol; verify contrast allergies.',
                        'description'         => 'Dynamic real-time fluoroscopic imaging.',
                        'base_price'          => 2200.00,
                        'stat_surcharge'      => 400.00,
                        'emergency_surcharge' => 600.00,
                        'status'              => 'active',
                        'effective_from'      => $today,
                        'version'             => 1,
                        'created_at'          => $now,
                        'updated_at'          => $now,
                    ],
                ];

                foreach ($defaults as $row) {
                    if (! DB::table('catalog_services')->where('code', $row['code'])->exists()) {
                        DB::table('catalog_services')->insert($row);
                    }
                }
            }
        }

        // 3. Additive priority extension & separate financial status columns on lab_requests
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `lab_requests` MODIFY COLUMN `priority` ENUM('Routine','Urgent','STAT','Emergency') NOT NULL DEFAULT 'Routine'");
        }

        Schema::table('lab_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('lab_requests', 'financial_status')) {
                $table->string('financial_status', 32)->default('Unpaid')->after('status');
            }
            if (! Schema::hasColumn('lab_requests', 'billing_mode')) {
                $table->string('billing_mode', 24)->default('Outpatient')->after('financial_status');
            }
            if (! Schema::hasColumn('lab_requests', 'emergency_billing_exception')) {
                $table->boolean('emergency_billing_exception')->default(false)->after('billing_mode');
            }
            if (! Schema::hasColumn('lab_requests', 'billing_forwarding_status')) {
                $table->string('billing_forwarding_status', 32)->default('Pending')->after('emergency_billing_exception');
            }
            if (! Schema::hasColumn('lab_requests', 'external_billing_reference')) {
                $table->string('external_billing_reference', 128)->nullable()->after('billing_forwarding_status');
            }
            if (! Schema::hasColumn('lab_requests', 'billing_confirmed_at')) {
                $table->timestamp('billing_confirmed_at')->nullable()->after('external_billing_reference');
            }
            if (! Schema::hasColumn('lab_requests', 'subtotal_amount')) {
                $table->decimal('subtotal_amount', 12, 2)->default(0.00)->after('billing_confirmed_at');
            }
            if (! Schema::hasColumn('lab_requests', 'surcharge_amount')) {
                $table->decimal('surcharge_amount', 12, 2)->default(0.00)->after('subtotal_amount');
            }
            if (! Schema::hasColumn('lab_requests', 'total_amount')) {
                $table->decimal('total_amount', 12, 2)->default(0.00)->after('surcharge_amount');
            }
        });

        // 4. Additive immutable pricing snapshot columns on lab_request_items
        Schema::table('lab_request_items', function (Blueprint $table) {
            if (! Schema::hasColumn('lab_request_items', 'test_code_snapshot')) {
                $table->string('test_code_snapshot', 60)->nullable()->after('lab_test_id');
            }
            if (! Schema::hasColumn('lab_request_items', 'test_name_snapshot')) {
                $table->string('test_name_snapshot', 255)->nullable()->after('test_code_snapshot');
            }
            if (! Schema::hasColumn('lab_request_items', 'quantity')) {
                $table->unsignedInteger('quantity')->default(1)->after('price_snapshot');
            }
            if (! Schema::hasColumn('lab_request_items', 'unit_price')) {
                $table->decimal('unit_price', 10, 2)->nullable()->after('quantity');
            }
            if (! Schema::hasColumn('lab_request_items', 'surcharge_type')) {
                $table->string('surcharge_type', 24)->default('none')->after('unit_price');
            }
            if (! Schema::hasColumn('lab_request_items', 'applied_surcharge')) {
                $table->decimal('applied_surcharge', 10, 2)->default(0.00)->after('surcharge_type');
            }
            if (! Schema::hasColumn('lab_request_items', 'subtotal')) {
                $table->decimal('subtotal', 12, 2)->nullable()->after('applied_surcharge');
            }
            if (! Schema::hasColumn('lab_request_items', 'pricing_snapshot_at')) {
                $table->timestamp('pricing_snapshot_at')->nullable()->after('subtotal');
            }
        });

        // Non-destructive backfill of unit_price/subtotal from existing price_snapshot where unset
        DB::table('lab_request_items')
            ->whereNull('unit_price')
            ->whereNotNull('price_snapshot')
            ->update([
                'unit_price' => DB::raw('price_snapshot'),
                'subtotal'   => DB::raw('price_snapshot'),
            ]);

        // 5. Additive priority extension, procedure reference & financial status columns on radiology_requests
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `radiology_requests` MODIFY COLUMN `priority` ENUM('Routine','Urgent','STAT','Emergency') NOT NULL DEFAULT 'Routine'");
        }

        Schema::table('radiology_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('radiology_requests', 'catalog_service_id')) {
                $table->foreignId('catalog_service_id')
                    ->nullable()
                    ->after('doctor_id')
                    ->constrained('catalog_services')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('radiology_requests', 'financial_status')) {
                $table->string('financial_status', 32)->default('Unpaid')->after('status');
            }
            if (! Schema::hasColumn('radiology_requests', 'billing_mode')) {
                $table->string('billing_mode', 24)->default('Outpatient')->after('financial_status');
            }
            if (! Schema::hasColumn('radiology_requests', 'emergency_billing_exception')) {
                $table->boolean('emergency_billing_exception')->default(false)->after('billing_mode');
            }
            if (! Schema::hasColumn('radiology_requests', 'billing_forwarding_status')) {
                $table->string('billing_forwarding_status', 32)->default('Pending')->after('emergency_billing_exception');
            }
            if (! Schema::hasColumn('radiology_requests', 'external_billing_reference')) {
                $table->string('external_billing_reference', 128)->nullable()->after('billing_forwarding_status');
            }
            if (! Schema::hasColumn('radiology_requests', 'billing_confirmed_at')) {
                $table->timestamp('billing_confirmed_at')->nullable()->after('external_billing_reference');
            }
            if (! Schema::hasColumn('radiology_requests', 'subtotal_amount')) {
                $table->decimal('subtotal_amount', 12, 2)->default(0.00)->after('billing_confirmed_at');
            }
            if (! Schema::hasColumn('radiology_requests', 'surcharge_amount')) {
                $table->decimal('surcharge_amount', 12, 2)->default(0.00)->after('subtotal_amount');
            }
            if (! Schema::hasColumn('radiology_requests', 'total_amount')) {
                $table->decimal('total_amount', 12, 2)->default(0.00)->after('surcharge_amount');
            }
        });

        // 6. Additive table: radiology_request_items (immutable RIS order item snapshots)
        if (! Schema::hasTable('radiology_request_items')) {
            Schema::create('radiology_request_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('radiology_request_id')->constrained('radiology_requests')->cascadeOnDelete();
                $table->foreignId('catalog_service_id')->nullable()->constrained('catalog_services')->nullOnDelete();
                $table->string('procedure_code_snapshot', 60)->nullable();
                $table->string('procedure_name_snapshot', 255);
                $table->string('modality_snapshot', 60)->nullable();
                $table->unsignedInteger('quantity')->default(1);
                $table->decimal('unit_price', 10, 2)->default(0.00);
                $table->string('surcharge_type', 24)->default('none');
                $table->decimal('applied_surcharge', 10, 2)->default(0.00);
                $table->decimal('subtotal', 12, 2)->default(0.00);
                $table->timestamp('pricing_snapshot_at')->nullable();
                $table->timestamps();

                $table->index('radiology_request_id');
            });
        }

        // 7. Additive table: service_pricing_histories (append-only pricing audit log)
        if (! Schema::hasTable('service_pricing_histories')) {
            Schema::create('service_pricing_histories', function (Blueprint $table) {
                $table->id();
                $table->string('service_type', 32); // 'lab_test' | 'ris_procedure'
                $table->unsignedBigInteger('service_id');
                $table->string('service_code', 60);
                $table->string('service_name', 255);
                $table->decimal('previous_price', 12, 2)->nullable();
                $table->decimal('new_price', 12, 2)->nullable();
                $table->decimal('previous_stat_surcharge', 10, 2)->nullable();
                $table->decimal('new_stat_surcharge', 10, 2)->nullable();
                $table->decimal('previous_emergency_surcharge', 10, 2)->nullable();
                $table->decimal('new_emergency_surcharge', 10, 2)->nullable();
                $table->string('previous_status', 32)->nullable();
                $table->string('new_status', 32)->nullable();
                $table->date('effective_date')->nullable();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reason', 500);
                $table->timestamp('created_at')->useCurrent();

                $table->index(['service_type', 'service_id']);
                $table->index('created_at');
            });
        }

        // 8. Additive table: service_price_change_requests (Department Head proposals -> Admin approval)
        if (! Schema::hasTable('service_price_change_requests')) {
            Schema::create('service_price_change_requests', function (Blueprint $table) {
                $table->id();
                $table->string('module', 10); // 'LIS' | 'RIS'
                $table->string('service_type', 32); // 'lab_test' | 'ris_procedure'
                $table->unsignedBigInteger('service_id');
                $table->string('service_code', 60);
                $table->string('service_name', 255);
                $table->decimal('current_price', 12, 2)->default(0.00);
                $table->decimal('proposed_price', 12, 2);
                $table->decimal('current_stat_surcharge', 10, 2)->default(0.00);
                $table->decimal('proposed_stat_surcharge', 10, 2)->default(0.00);
                $table->decimal('current_emergency_surcharge', 10, 2)->default(0.00);
                $table->decimal('proposed_emergency_surcharge', 10, 2)->default(0.00);
                $table->date('proposed_effective_date')->nullable();
                $table->string('reason', 500);
                $table->string('status', 24)->default('Pending'); // Pending | Approved | Rejected
                $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_notes', 500)->nullable();
                $table->timestamps();

                $table->index(['module', 'status']);
                $table->index(['service_type', 'service_id']);
            });
        }

        // 9. Additive table: diagnostic_billing_forwardings (DTCS-side Billing/Cashier integration boundary)
        if (! Schema::hasTable('diagnostic_billing_forwardings')) {
            Schema::create('diagnostic_billing_forwardings', function (Blueprint $table) {
                $table->id();
                $table->string('forwarding_no', 64)->unique();
                $table->string('idempotency_key', 128)->unique();
                $table->string('order_type', 32); // 'lab_request' | 'radiology_request'
                $table->unsignedBigInteger('order_id');
                $table->string('order_reference', 64);
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->string('patient_type', 24)->default('Outpatient');
                $table->string('billing_mode', 24)->default('Outpatient'); // Outpatient | Inpatient | Emergency
                $table->boolean('emergency_exception')->default(false);
                $table->longText('items_payload');
                $table->decimal('subtotal_amount', 12, 2)->default(0.00);
                $table->decimal('surcharge_amount', 12, 2)->default(0.00);
                $table->decimal('total_amount', 12, 2)->default(0.00);
                $table->string('financial_status', 32)->default('Unpaid');
                $table->string('forwarding_status', 32)->default('Pending');
                $table->string('integration_mode', 64)->default('Pending External Billing Contract');
                $table->string('external_billing_reference', 128)->nullable();
                $table->timestamp('confirmed_by_external_at')->nullable();
                $table->foreignId('forwarded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['order_type', 'order_id']);
                $table->index(['financial_status', 'forwarding_status'], 'dbf_fin_fwd_idx');
            });
        }
    }

    public function down(): void
    {
        // Additive production-safe migration: do not drop existing production columns or tables destructively.
    }
};
