<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive migration recording Emergency surgery starts initiated without routine Admin approval.
 *
 * Preserves `approval_status`, `approved_by`, `approved_at`, and `approval_notes` untouched
 * so Admin approval history is never overwritten or falsified during emergency care.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('surgery_schedules')) {
            return;
        }

        Schema::table('surgery_schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('surgery_schedules', 'emergency_override_used')) {
                $table->boolean('emergency_override_used')->default(false)->after('approval_notes');
            }
            if (! Schema::hasColumn('surgery_schedules', 'emergency_started_by')) {
                $table->unsignedBigInteger('emergency_started_by')->nullable()->after('emergency_override_used');
            }
            if (! Schema::hasColumn('surgery_schedules', 'emergency_started_at')) {
                $table->timestamp('emergency_started_at')->nullable()->after('emergency_started_by');
            }
            if (! Schema::hasColumn('surgery_schedules', 'emergency_justification')) {
                $table->text('emergency_justification')->nullable()->after('emergency_started_at');
            }
            if (! Schema::hasColumn('surgery_schedules', 'emergency_approval_status_at_start')) {
                $table->string('emergency_approval_status_at_start', 32)->nullable()->after('emergency_justification');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('surgery_schedules')) {
            return;
        }

        Schema::table('surgery_schedules', function (Blueprint $table) {
            foreach ([
                'emergency_approval_status_at_start',
                'emergency_justification',
                'emergency_started_at',
                'emergency_started_by',
                'emergency_override_used',
            ] as $col) {
                if (Schema::hasColumn('surgery_schedules', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
