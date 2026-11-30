<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend lab_tests with technical catalog, turnaround, availability, and approved critical threshold fields
        Schema::table('lab_tests', function (Blueprint $table) {
            if (! Schema::hasColumn('lab_tests', 'specimen_type')) {
                $table->string('specimen_type', 100)->nullable()->after('method');
            }
            if (! Schema::hasColumn('lab_tests', 'required_container')) {
                $table->string('required_container', 120)->nullable()->after('specimen_type');
            }
            if (! Schema::hasColumn('lab_tests', 'expected_turnaround_minutes')) {
                $table->unsignedInteger('expected_turnaround_minutes')->nullable()->after('required_container');
            }
            if (! Schema::hasColumn('lab_tests', 'availability_status')) {
                $table->string('availability_status', 30)->default('Available')->after('is_active');
            }
            if (! Schema::hasColumn('lab_tests', 'critical_low')) {
                $table->decimal('critical_low', 12, 4)->nullable()->after('availability_status');
            }
            if (! Schema::hasColumn('lab_tests', 'critical_high')) {
                $table->decimal('critical_high', 12, 4)->nullable()->after('critical_low');
            }
            if (! Schema::hasColumn('lab_tests', 'critical_threshold_notes')) {
                $table->string('critical_threshold_notes', 255)->nullable()->after('critical_high');
            }
            if (! Schema::hasColumn('lab_tests', 'critical_thresholds_approved_by')) {
                $table->foreignId('critical_thresholds_approved_by')->nullable()->after('critical_threshold_notes')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('lab_tests', 'critical_thresholds_approved_at')) {
                $table->timestamp('critical_thresholds_approved_at')->nullable()->after('critical_thresholds_approved_by');
            }
        });

        // 2. Extend lab_request_items with historical price_snapshot
        Schema::table('lab_request_items', function (Blueprint $table) {
            if (! Schema::hasColumn('lab_request_items', 'price_snapshot')) {
                $table->decimal('price_snapshot', 10, 2)->nullable()->after('status');
            }
        });

        // 3. Versioned Reference Ranges for Lab Tests
        if (! Schema::hasTable('lab_test_reference_ranges')) {
            Schema::create('lab_test_reference_ranges', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lab_test_id')->constrained('lab_tests')->cascadeOnDelete();
                $table->string('age_group', 60)->default('Adult');
                $table->unsignedSmallInteger('age_min_years')->nullable();
                $table->unsignedSmallInteger('age_max_years')->nullable();
                $table->string('sex', 20)->default('All');
                $table->string('population_label', 100)->nullable();
                $table->decimal('range_low', 12, 4)->nullable();
                $table->decimal('range_high', 12, 4)->nullable();
                $table->string('range_text', 150);
                $table->string('unit', 50)->nullable();
                $table->string('method_or_analyzer', 120)->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->date('effective_date');
                $table->boolean('is_active')->default(true);
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['lab_test_id', 'is_active'], 'idx_lab_ref_ranges_test_active');
            });
        }

        // 4. Unified Specimen Tracking
        if (! Schema::hasTable('lab_specimens')) {
            Schema::create('lab_specimens', function (Blueprint $table) {
                $table->id();
                $table->string('specimen_no', 40)->unique();
                $table->foreignId('lab_request_id')->constrained('lab_requests')->cascadeOnDelete();
                $table->foreignId('lab_request_item_id')->nullable()->constrained('lab_request_items')->nullOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->string('specimen_type', 100);
                $table->string('container_type', 120)->nullable();
                $table->string('collection_source', 40)->nullable();
                $table->timestamp('collected_at')->nullable();
                $table->string('collected_by_name', 120)->nullable();
                $table->timestamp('received_at')->nullable();
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 30)->default('Awaiting Specimen');
                $table->string('acceptance_status', 20)->default('Pending');
                $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('accepted_at')->nullable();
                $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('rejected_at')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->foreignId('processing_started_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('processing_started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->foreignId('replaced_specimen_id')->nullable()->constrained('lab_specimens')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['lab_request_id', 'status'], 'idx_lab_specimens_req_status');
                $table->index(['lab_request_item_id', 'acceptance_status'], 'idx_lab_specimens_item_acc');
                $table->index('status', 'idx_lab_specimens_status');
                $table->index('acceptance_status', 'idx_lab_specimens_acceptance');
            });
        }

        // 5. Specimen Inspection Checklists
        if (! Schema::hasTable('lab_specimen_inspections')) {
            Schema::create('lab_specimen_inspections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lab_specimen_id')->constrained('lab_specimens')->cascadeOnDelete();
                $table->foreignId('inspected_by')->constrained('users')->cascadeOnDelete();
                $table->boolean('patient_identity_verified')->default(false);
                $table->boolean('specimen_type_verified')->default(false);
                $table->boolean('labeling_verified')->default(false);
                $table->boolean('container_suitable')->default(false);
                $table->boolean('quantity_sufficient')->default(false);
                $table->boolean('condition_acceptable')->default(false);
                $table->text('issues_noted')->nullable();
                $table->string('decision', 20)->default('Pending');
                $table->timestamp('inspected_at');
                $table->timestamps();

                $table->index('lab_specimen_id', 'idx_lab_spec_insp_spec');
            });
        }

        // 6. Specimen Status Audit History
        if (! Schema::hasTable('lab_specimen_status_histories')) {
            Schema::create('lab_specimen_status_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lab_specimen_id')->constrained('lab_specimens')->cascadeOnDelete();
                $table->string('from_status', 30)->nullable();
                $table->string('to_status', 30);
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamp('changed_at');
                $table->timestamps();

                $table->index(['lab_specimen_id', 'changed_at'], 'idx_lab_spec_hist_spec_time');
            });
        }

        // 7. Critical Alerts Queue (deduplicated per lab_result_id + alert_level)
        if (! Schema::hasTable('lab_critical_alerts')) {
            Schema::create('lab_critical_alerts', function (Blueprint $table) {
                $table->id();
                $table->string('alert_no', 40)->unique();
                $table->foreignId('lab_result_id')->constrained('lab_results')->cascadeOnDelete();
                $table->foreignId('lab_request_id')->constrained('lab_requests')->cascadeOnDelete();
                $table->foreignId('lab_test_id')->constrained('lab_tests')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->string('result_value', 120);
                $table->string('unit', 50)->nullable();
                $table->string('critical_threshold', 120);
                $table->string('alert_level', 30);
                $table->string('verification_status', 20)->default('Pending');
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->string('notification_status', 25)->default('Pending');
                $table->foreignId('notified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('notified_at')->nullable();
                $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('acknowledged_at')->nullable();
                $table->timestamp('detected_at');
                $table->timestamps();

                $table->unique(['lab_result_id', 'alert_level'], 'uq_lab_crit_alert_result_level');
                $table->index(['notification_status', 'verification_status'], 'idx_lab_crit_alert_status');
                $table->index('detected_at', 'idx_lab_crit_alert_detected');
            });
        }

        // 8. Critical Alert Notification & Acknowledgement Log
        if (! Schema::hasTable('lab_critical_alert_notifications')) {
            Schema::create('lab_critical_alert_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lab_critical_alert_id')->constrained('lab_critical_alerts')->cascadeOnDelete();
                $table->string('action_type', 30);
                $table->foreignId('notified_recipient_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('notified_recipient_name', 120)->nullable();
                $table->string('channel', 50)->nullable();
                $table->boolean('read_back_confirmed')->default(false);
                $table->text('notes')->nullable();
                $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
                $table->timestamp('recorded_at');
                $table->timestamps();

                $table->index('lab_critical_alert_id', 'idx_lab_crit_notif_alert');
            });
        }

        // 9. Lab Resource Monitoring (Reagents & Consumables — Read-only / Monitoring Scope)
        if (! Schema::hasTable('lab_resources')) {
            Schema::create('lab_resources', function (Blueprint $table) {
                $table->id();
                $table->string('resource_code', 40)->unique();
                $table->string('name', 150);
                $table->string('category', 80);
                $table->decimal('available_quantity', 12, 2)->default(0);
                $table->decimal('reorder_level', 12, 2)->default(10);
                $table->string('unit', 40);
                $table->string('lot_number', 80)->nullable();
                $table->date('expiration_date')->nullable();
                $table->string('storage_location', 120)->nullable();
                $table->string('supply_reference', 100)->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['category', 'is_active'], 'idx_lab_resources_cat_active');
                $table->index('expiration_date', 'idx_lab_resources_expiry');
            });
        }

        // 10. Seed granular LIS permissions idempotently
        $this->seedLisPermissions();

        // 11. Seed initial laboratory resource monitoring entries only if empty
        $this->seedInitialLabResources();
    }

    protected function seedLisPermissions(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles') || ! Schema::hasTable('permission_role')) {
            return;
        }

        $now = now();
        $permissions = [
            ['slug' => 'lis.specimens.view',          'name' => 'View Laboratory Specimens',         'module' => 'Laboratory'],
            ['slug' => 'lis.specimens.manage',        'name' => 'Receive & Manage Lab Specimens',    'module' => 'Laboratory'],
            ['slug' => 'lis.alerts.view',             'name' => 'View Critical Lab Alerts',          'module' => 'Laboratory'],
            ['slug' => 'lis.alerts.manage',           'name' => 'Record Critical Alert Notifications','module' => 'Laboratory'],
            ['slug' => 'lis.alerts.acknowledge',      'name' => 'Acknowledge Critical Lab Alerts',   'module' => 'Laboratory'],
            ['slug' => 'lis.catalog.view',            'name' => 'View Lab Test Catalog & Ranges',    'module' => 'Laboratory'],
            ['slug' => 'lis.catalog.manage',          'name' => 'Manage Lab Test Technical Config',  'module' => 'Laboratory'],
            ['slug' => 'lis.catalog.approve_ranges',  'name' => 'Approve Lab Ranges & Critical Limits','module' => 'Laboratory'],
            ['slug' => 'lis.resources.view',          'name' => 'Monitor Lab Reagents & Consumables','module' => 'Laboratory'],
        ];

        $permIds = [];
        foreach ($permissions as $perm) {
            $existing = DB::table('permissions')->where('slug', $perm['slug'])->first();
            if ($existing) {
                $permIds[$perm['slug']] = $existing->id;
            } else {
                $permIds[$perm['slug']] = DB::table('permissions')->insertGetId([
                    'name'       => $perm['name'],
                    'slug'       => $perm['slug'],
                    'module'     => $perm['module'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $roleGrants = [
            'med-tech' => [
                'lis.specimens.view',
                'lis.specimens.manage',
                'lis.alerts.view',
                'lis.alerts.manage',
                'lis.alerts.acknowledge',
                'lis.catalog.view',
                'lis.catalog.manage',
                'lis.resources.view',
            ],
            'senior-med-tech' => [
                'lis.specimens.view',
                'lis.specimens.manage',
                'lis.alerts.view',
                'lis.alerts.manage',
                'lis.alerts.acknowledge',
                'lis.catalog.view',
                'lis.catalog.manage',
                'lis.catalog.approve_ranges',
                'lis.resources.view',
            ],
            'doctor' => [
                'lis.alerts.view',
                'lis.alerts.acknowledge',
                'lis.catalog.view',
            ],
            'admin' => [
                'lis.specimens.view',
                'lis.alerts.view',
                'lis.catalog.view',
                'lis.resources.view',
            ],
            'super_admin' => [
                'lis.specimens.view',
                'lis.alerts.view',
                'lis.catalog.view',
                'lis.catalog.manage',
                'lis.catalog.approve_ranges',
                'lis.resources.view',
            ],
        ];

        foreach ($roleGrants as $roleSlug => $slugs) {
            $role = DB::table('roles')->where('slug', $roleSlug)->first();
            if (! $role) {
                continue;
            }
            foreach ($slugs as $slug) {
                $pid = $permIds[$slug] ?? null;
                if (! $pid) {
                    continue;
                }
                $exists = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $pid)
                    ->exists();
                if (! $exists) {
                    DB::table('permission_role')->insert([
                        'role_id'       => $role->id,
                        'permission_id' => $pid,
                    ]);
                }
            }
        }
    }

    protected function seedInitialLabResources(): void
    {
        if (! Schema::hasTable('lab_resources') || DB::table('lab_resources')->count() > 0) {
            return;
        }

        $now = now();
        $rows = [
            [
                'resource_code'      => 'LAB-RGT-001',
                'name'               => 'Hematology Diluent Isotonic Solution (20L)',
                'category'           => 'Reagent',
                'available_quantity' => 14.00,
                'reorder_level'      => 5.00,
                'unit'               => 'Cubetainers',
                'lot_number'         => 'HEM-2026-410A',
                'expiration_date'    => now()->addMonths(8)->toDateString(),
                'storage_location'   => 'Hematology Section — Shelf A1',
                'supply_reference'   => 'SC-LIS-DIL20',
                'notes'              => 'Used on Sysmex / Mindray 5-part hematology analyzer.',
                'is_active'          => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'resource_code'      => 'LAB-RGT-002',
                'name'               => 'Glucose Hexokinase Reagent Kit',
                'category'           => 'Reagent',
                'available_quantity' => 3.00,
                'reorder_level'      => 5.00,
                'unit'               => 'Kits',
                'lot_number'         => 'CHM-2026-882B',
                'expiration_date'    => now()->addMonths(4)->toDateString(),
                'storage_location'   => 'Clinical Chemistry Cold Room (2-8°C)',
                'supply_reference'   => 'SC-LIS-GLUHK',
                'notes'              => 'Low stock warning: submit Supply Chain requisition before next shift.',
                'is_active'          => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'resource_code'      => 'LAB-TUB-003',
                'name'               => 'EDTA K2 Vacuum Blood Collection Tubes (4mL, Lavender Top)',
                'category'           => 'Collection Tube',
                'available_quantity' => 420.00,
                'reorder_level'      => 100.00,
                'unit'               => 'Tubes',
                'lot_number'         => 'VAC-2026-119L',
                'expiration_date'    => now()->addMonths(14)->toDateString(),
                'storage_location'   => 'Phlebotomy & Receiving Bench — Bin 2',
                'supply_reference'   => 'SC-LIS-EDTA4',
                'notes'              => 'Standard tube for CBC and HbA1c specimens.',
                'is_active'          => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'resource_code'      => 'LAB-CON-004',
                'name'               => 'Urinalysis 10-Parameter Reagent Strips (100s)',
                'category'           => 'Consumable',
                'available_quantity' => 8.00,
                'reorder_level'      => 4.00,
                'unit'               => 'Canisters',
                'lot_number'         => 'URN-2026-205C',
                'expiration_date'    => now()->addDays(25)->toDateString(),
                'storage_location'   => 'Clinical Microscopy — Dry Cabinet 1',
                'supply_reference'   => 'SC-LIS-UR10S',
                'notes'              => 'Near expiry — prioritize FIFO consumption and verify desiccant seal.',
                'is_active'          => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'resource_code'      => 'LAB-RGT-005',
                'name'               => 'Lipid Profile Enzymatic Reagent Pack',
                'category'           => 'Reagent',
                'available_quantity' => 0.00,
                'reorder_level'      => 3.00,
                'unit'               => 'Packs',
                'lot_number'         => 'LIP-2026-091D',
                'expiration_date'    => now()->addMonths(5)->toDateString(),
                'storage_location'   => 'Clinical Chemistry Cold Room (2-8°C)',
                'supply_reference'   => 'SC-LIS-LIPID',
                'notes'              => 'Out of stock — coordinate with Hospital Supply Chain for replenishment.',
                'is_active'          => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
            [
                'resource_code'      => 'LAB-CTL-006',
                'name'               => 'Electrolyte ISE Calibration Standard Pack',
                'category'           => 'Control / Calibrator',
                'available_quantity' => 2.00,
                'reorder_level'      => 2.00,
                'unit'               => 'Packs',
                'lot_number'         => 'ISE-2025-774X',
                'expiration_date'    => now()->subDays(5)->toDateString(),
                'storage_location'   => 'Quarantine Shelf — Chemistry Section',
                'supply_reference'   => 'SC-LIS-ISECAL',
                'notes'              => 'Expired lot — quarantined; do not use for clinical runs.',
                'is_active'          => true,
                'created_at'         => $now,
                'updated_at'         => $now,
            ],
        ];

        DB::table('lab_resources')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_resources');
        Schema::dropIfExists('lab_critical_alert_notifications');
        Schema::dropIfExists('lab_critical_alerts');
        Schema::dropIfExists('lab_specimen_status_histories');
        Schema::dropIfExists('lab_specimen_inspections');
        Schema::dropIfExists('lab_specimens');
        Schema::dropIfExists('lab_test_reference_ranges');

        Schema::table('lab_request_items', function (Blueprint $table) {
            if (Schema::hasColumn('lab_request_items', 'price_snapshot')) {
                $table->dropColumn('price_snapshot');
            }
        });

        Schema::table('lab_tests', function (Blueprint $table) {
            foreach ([
                'critical_thresholds_approved_at',
                'critical_thresholds_approved_by',
                'critical_threshold_notes',
                'critical_high',
                'critical_low',
                'availability_status',
                'expected_turnaround_minutes',
                'required_container',
                'specimen_type',
            ] as $col) {
                if (Schema::hasColumn('lab_tests', $col)) {
                    if ($col === 'critical_thresholds_approved_by') {
                        $table->dropConstrainedForeignId($col);
                    } else {
                        $table->dropColumn($col);
                    }
                }
            }
        });
    }
};
