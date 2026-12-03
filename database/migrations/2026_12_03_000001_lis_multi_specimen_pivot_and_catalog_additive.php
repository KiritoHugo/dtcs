<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add configurable specimen collection & panel fields to lab_tests
        Schema::table('lab_tests', function (Blueprint $table) {
            if (! Schema::hasColumn('lab_tests', 'min_specimen_volume')) {
                $table->string('min_specimen_volume', 50)->nullable()->after('required_container');
            }
            if (! Schema::hasColumn('lab_tests', 'collection_instructions')) {
                $table->text('collection_instructions')->nullable()->after('min_specimen_volume');
            }
            if (! Schema::hasColumn('lab_tests', 'fasting_required')) {
                $table->boolean('fasting_required')->default(false)->after('collection_instructions');
            }
            if (! Schema::hasColumn('lab_tests', 'handling_instructions')) {
                $table->string('handling_instructions', 255)->nullable()->after('fasting_required');
            }
            if (! Schema::hasColumn('lab_tests', 'result_type')) {
                $table->string('result_type', 30)->default('Numeric')->after('handling_instructions');
            }
            if (! Schema::hasColumn('lab_tests', 'allow_specimen_sharing')) {
                $table->boolean('allow_specimen_sharing')->default(true)->after('result_type');
            }
            if (! Schema::hasColumn('lab_tests', 'is_panel')) {
                $table->boolean('is_panel')->default(false)->after('allow_specimen_sharing');
            }
        });

        // 2. Panel/Profile component test mapping table (expands panels into individual requested tests)
        if (! Schema::hasTable('lab_test_panel_items')) {
            Schema::create('lab_test_panel_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('panel_test_id')->constrained('lab_tests')->cascadeOnDelete();
                $table->foreignId('component_test_id')->constrained('lab_tests')->cascadeOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['panel_test_id', 'component_test_id'], 'uq_lab_panel_component');
            });
        }

        // 3. Many-to-Many Specimen <-> Requested Test Association Table (supports sharing + recollection history)
        // Enforces strictly ONE current active specimen assignment per requested_test_id at the DB level
        // via uq_srt_one_current_per_test (active_flag = 1 when is_current = true, NULL for historical rows).
        if (! Schema::hasTable('specimen_requested_test')) {
            Schema::create('specimen_requested_test', function (Blueprint $table) {
                $table->id();
                $table->foreignId('specimen_id')->constrained('lab_specimens')->cascadeOnDelete();
                $table->foreignId('requested_test_id')->constrained('lab_request_items')->cascadeOnDelete();
                $table->boolean('is_current')->default(true);
                $table->unsignedTinyInteger('active_flag')->nullable()->default(1);
                $table->timestamp('assigned_at')->nullable();
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('replaced_at')->nullable();
                $table->text('replacement_reason')->nullable();
                $table->timestamps();

                $table->unique(['specimen_id', 'requested_test_id'], 'uq_srt_specimen_test');
                $table->unique(['requested_test_id', 'active_flag'], 'uq_srt_one_current_per_test');
                $table->index(['specimen_id', 'is_current'], 'idx_srt_specimen_current');
                $table->index(['requested_test_id', 'is_current'], 'idx_srt_test_current');
            });
        }

        // 4. Additively expand lab_requests.status and lab_request_items.status ENUMs (preserving all existing values)
        if (DB::getDriverName() === 'mysql') {
            if (Schema::hasColumn('lab_requests', 'status')) {
                DB::statement("ALTER TABLE lab_requests MODIFY COLUMN status ENUM('Pending','Accepted','Returned for Clarification','In Progress','Partially Completed','Completed','Cancelled') NOT NULL DEFAULT 'Pending'");
            }
            if (Schema::hasColumn('lab_request_items', 'status')) {
                DB::statement("ALTER TABLE lab_request_items MODIFY COLUMN status ENUM('Pending','Awaiting Specimen','Ready for Testing','In Progress','Processing','Completed','Cancelled') NOT NULL DEFAULT 'Pending'");
            }
        }

        // 5. Non-destructive backfill of existing lab_specimens into specimen_requested_test
        $this->backfillExistingSpecimenAssignments();
    }

    protected function backfillExistingSpecimenAssignments(): void
    {
        if (! Schema::hasTable('lab_specimens') || ! Schema::hasTable('specimen_requested_test')) {
            return;
        }

        $existingSpecimens = DB::table('lab_specimens')
            ->whereNotNull('lab_request_item_id')
            ->orderByDesc('id')
            ->get();

        $assignedCurrentItems = [];
        $now = now();

        foreach ($existingSpecimens as $spec) {
            $itemId = (int) $spec->lab_request_item_id;
            $alreadyExists = DB::table('specimen_requested_test')
                ->where('specimen_id', $spec->id)
                ->where('requested_test_id', $itemId)
                ->exists();

            if ($alreadyExists) {
                continue;
            }

            $isRejected = $spec->status === 'Rejected' || $spec->acceptance_status === 'Rejected';
            $isCurrent  = ! $isRejected && ! isset($assignedCurrentItems[$itemId]);

            if ($isCurrent) {
                $assignedCurrentItems[$itemId] = true;
            }

            DB::table('specimen_requested_test')->insert([
                'specimen_id'        => $spec->id,
                'requested_test_id'  => $itemId,
                'is_current'         => $isCurrent,
                'active_flag'        => $isCurrent ? 1 : null,
                'assigned_at'        => $spec->created_at ?? $now,
                'assigned_by'        => $spec->received_by ?? null,
                'replaced_at'        => $isRejected ? ($spec->rejected_at ?? $now) : null,
                'replacement_reason' => $isRejected ? $spec->rejection_reason : null,
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('specimen_requested_test');
        Schema::dropIfExists('lab_test_panel_items');

        Schema::table('lab_tests', function (Blueprint $table) {
            $cols = array_filter([
                'is_panel',
                'allow_specimen_sharing',
                'result_type',
                'handling_instructions',
                'fasting_required',
                'collection_instructions',
                'min_specimen_volume',
            ], fn (string $c) => Schema::hasColumn('lab_tests', $c));

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
