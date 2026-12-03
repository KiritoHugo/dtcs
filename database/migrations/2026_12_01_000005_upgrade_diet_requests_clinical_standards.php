<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('diet_requests')) {
            return;
        }

        // 1. Expand diet_requests.status enum additively (preserving all existing values)
        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE `diet_requests` MODIFY COLUMN `status` " .
                "ENUM('Pending','Accepted','Returned for Clarification','Rejected','Active','Completed','Cancelled','Discontinued') " .
                "NOT NULL DEFAULT 'Pending'"
            );
        }

        // 2. Add structured hospital clinical diet-order columns additively
        Schema::table('diet_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('diet_requests', 'patient_admission_id')) {
                $table->unsignedBigInteger('patient_admission_id')->nullable()->after('doctor_id');
                $table->index('patient_admission_id', 'idx_diet_req_admission');
            }
            if (! Schema::hasColumn('diet_requests', 'encounter_status')) {
                $table->string('encounter_status', 32)->nullable()->after('patient_admission_id');
            }
            if (! Schema::hasColumn('diet_requests', 'admission_no')) {
                $table->string('admission_no', 64)->nullable()->after('encounter_status');
            }
            if (! Schema::hasColumn('diet_requests', 'ward_room_bed')) {
                $table->string('ward_room_bed', 255)->nullable()->after('admission_no');
            }
            if (! Schema::hasColumn('diet_requests', 'food_texture')) {
                $table->string('food_texture', 64)->nullable()->after('diet_type');
            }
            if (! Schema::hasColumn('diet_requests', 'fluid_consistency')) {
                $table->string('fluid_consistency', 64)->nullable()->after('food_texture');
            }
            if (! Schema::hasColumn('diet_requests', 'fluid_restriction_ml')) {
                $table->unsignedInteger('fluid_restriction_ml')->nullable()->after('fluid_consistency');
            }
            if (! Schema::hasColumn('diet_requests', 'feeding_instructions')) {
                $table->json('feeding_instructions')->nullable()->after('fluid_restriction_ml');
            }
            if (! Schema::hasColumn('diet_requests', 'feeding_instructions_other')) {
                $table->string('feeding_instructions_other', 500)->nullable()->after('feeding_instructions');
            }
            if (! Schema::hasColumn('diet_requests', 'documented_allergies')) {
                $table->json('documented_allergies')->nullable()->after('allergies');
            }
            if (! Schema::hasColumn('diet_requests', 'additional_allergies')) {
                $table->json('additional_allergies')->nullable()->after('documented_allergies');
            }
            if (! Schema::hasColumn('diet_requests', 'food_intolerances')) {
                $table->json('food_intolerances')->nullable()->after('additional_allergies');
            }
            if (! Schema::hasColumn('diet_requests', 'food_restrictions_list')) {
                $table->json('food_restrictions_list')->nullable()->after('food_restrictions');
            }
            if (! Schema::hasColumn('diet_requests', 'clinical_indication')) {
                $table->text('clinical_indication')->nullable()->after('food_restrictions_list');
            }
            if (! Schema::hasColumn('diet_requests', 'nutrition_considerations')) {
                $table->text('nutrition_considerations')->nullable()->after('clinical_notes');
            }
            if (! Schema::hasColumn('diet_requests', 'effective_at')) {
                $table->timestamp('effective_at')->nullable()->after('requested_at');
            }
            if (! Schema::hasColumn('diet_requests', 'duration_type')) {
                $table->string('duration_type', 32)->nullable()->after('effective_at');
            }
            if (! Schema::hasColumn('diet_requests', 'end_date')) {
                $table->date('end_date')->nullable()->after('duration_type');
            }
            if (! Schema::hasColumn('diet_requests', 'review_date')) {
                $table->date('review_date')->nullable()->after('end_date');
            }
            if (! Schema::hasColumn('diet_requests', 'is_npo')) {
                $table->boolean('is_npo')->default(false)->after('review_date');
                $table->index('is_npo', 'idx_diet_req_is_npo');
            }
            if (! Schema::hasColumn('diet_requests', 'npo_discontinuation_plan')) {
                $table->string('npo_discontinuation_plan', 500)->nullable()->after('is_npo');
            }
            if (! Schema::hasColumn('diet_requests', 'dietitian_review_notes')) {
                $table->text('dietitian_review_notes')->nullable()->after('npo_discontinuation_plan');
            }
            if (! Schema::hasColumn('diet_requests', 'reviewed_by')) {
                $table->unsignedBigInteger('reviewed_by')->nullable()->after('dietitian_review_notes');
            }
            if (! Schema::hasColumn('diet_requests', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            }
            if (! Schema::hasColumn('diet_requests', 'discontinued_reason')) {
                $table->text('discontinued_reason')->nullable()->after('reviewed_at');
            }
            if (! Schema::hasColumn('diet_requests', 'discontinued_by')) {
                $table->unsignedBigInteger('discontinued_by')->nullable()->after('discontinued_reason');
            }
            if (! Schema::hasColumn('diet_requests', 'discontinued_at')) {
                $table->timestamp('discontinued_at')->nullable()->after('discontinued_by');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('diet_requests')) {
            return;
        }

        Schema::table('diet_requests', function (Blueprint $table) {
            $dropCols = array_filter([
                'patient_admission_id',
                'encounter_status',
                'admission_no',
                'ward_room_bed',
                'food_texture',
                'fluid_consistency',
                'fluid_restriction_ml',
                'feeding_instructions',
                'feeding_instructions_other',
                'documented_allergies',
                'additional_allergies',
                'food_intolerances',
                'food_restrictions_list',
                'clinical_indication',
                'nutrition_considerations',
                'effective_at',
                'duration_type',
                'end_date',
                'review_date',
                'is_npo',
                'npo_discontinuation_plan',
                'dietitian_review_notes',
                'reviewed_by',
                'reviewed_at',
                'discontinued_reason',
                'discontinued_by',
                'discontinued_at',
            ], fn (string $col) => Schema::hasColumn('diet_requests', $col));

            if (Schema::hasColumn('diet_requests', 'patient_admission_id')) {
                $table->dropIndex('idx_diet_req_admission');
            }
            if (Schema::hasColumn('diet_requests', 'is_npo')) {
                $table->dropIndex('idx_diet_req_is_npo');
            }

            if (! empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
