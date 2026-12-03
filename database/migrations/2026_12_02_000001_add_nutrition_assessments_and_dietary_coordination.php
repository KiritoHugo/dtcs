<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('nutrition_assessments')) {
            Schema::create('nutrition_assessments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('diet_request_id')->constrained('diet_requests')->cascadeOnDelete();
                $table->foreignId('diet_plan_id')->nullable()->constrained('diet_plans')->nullOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('dietitian_id')->constrained('users')->cascadeOnDelete();
                $table->string('assessment_type', 32)->default('Initial');
                $table->text('medical_dietary_history')->nullable();
                $table->decimal('weight_kg', 6, 2)->nullable();
                $table->decimal('height_cm', 6, 2)->nullable();
                $table->decimal('bmi', 5, 2)->nullable();
                $table->text('nutritional_measurements')->nullable();
                $table->text('nutritional_requirements')->nullable();
                $table->text('nutrition_concerns')->nullable();
                $table->text('assessment_findings');
                $table->text('recommendations');
                $table->timestamp('assessed_at')->nullable();
                $table->timestamps();

                $table->index(['diet_request_id', 'assessed_at'], 'na_request_assessed_idx');
                $table->index(['patient_id', 'assessed_at'], 'na_patient_assessed_idx');
                $table->index(['diet_plan_id', 'assessed_at'], 'na_plan_assessed_idx');
            });
        }

        if (! Schema::hasTable('dietary_coordination_logs')) {
            Schema::create('dietary_coordination_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('diet_plan_id')->nullable()->constrained('diet_plans')->nullOnDelete();
                $table->foreignId('diet_request_id')->constrained('diet_requests')->cascadeOnDelete();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('dietitian_id')->constrained('users')->cascadeOnDelete();
                $table->string('coordination_status', 64)->default('Coordinated with Food Service');
                $table->text('food_service_notes');
                $table->text('special_instructions_summary')->nullable();
                $table->timestamp('effective_at')->nullable();
                $table->timestamp('coordinated_at')->nullable();
                $table->timestamps();

                $table->index(['diet_request_id', 'coordinated_at'], 'dcl_request_coord_idx');
                $table->index(['diet_plan_id', 'coordinated_at'], 'dcl_plan_coord_idx');
                $table->index(['patient_id', 'coordinated_at'], 'dcl_patient_coord_idx');
            });
        }

        Schema::table('diet_plans', function (Blueprint $table) {
            if (! Schema::hasColumn('diet_plans', 'coordination_status')) {
                $table->string('coordination_status', 64)->nullable()->after('notes');
            }
            if (! Schema::hasColumn('diet_plans', 'coordination_notes')) {
                $table->text('coordination_notes')->nullable()->after('coordination_status');
            }
            if (! Schema::hasColumn('diet_plans', 'last_coordinated_at')) {
                $table->timestamp('last_coordinated_at')->nullable()->after('coordination_notes');
            }
            if (! Schema::hasColumn('diet_plans', 'last_coordinated_by')) {
                $table->unsignedBigInteger('last_coordinated_by')->nullable()->after('last_coordinated_at');
            }
        });

        Schema::table('diet_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('diet_requests', 'npo_acknowledged_by')) {
                $table->unsignedBigInteger('npo_acknowledged_by')->nullable()->after('npo_discontinuation_plan');
            }
            if (! Schema::hasColumn('diet_requests', 'npo_acknowledged_at')) {
                $table->timestamp('npo_acknowledged_at')->nullable()->after('npo_acknowledged_by');
            }
            if (! Schema::hasColumn('diet_requests', 'npo_coordination_notes')) {
                $table->text('npo_coordination_notes')->nullable()->after('npo_acknowledged_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('diet_requests', function (Blueprint $table) {
            $cols = array_filter(
                ['npo_coordination_notes', 'npo_acknowledged_at', 'npo_acknowledged_by'],
                fn (string $c) => Schema::hasColumn('diet_requests', $c)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('diet_plans', function (Blueprint $table) {
            $cols = array_filter(
                ['last_coordinated_by', 'last_coordinated_at', 'coordination_notes', 'coordination_status'],
                fn (string $c) => Schema::hasColumn('diet_plans', $c)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::dropIfExists('dietary_coordination_logs');
        Schema::dropIfExists('nutrition_assessments');
    }
};
