<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Additive migration for SORS Surgery Cancellation, Postponement, Rescheduling,
 * and Delay Management.
 *
 * Strictly additive and non-destructive:
 *  - Preserves all existing surgery_requests and surgery_schedules rows and approval history.
 *  - Extends status enums safely without dropping or renaming columns.
 *  - Adds cancellation/postponement/replacement-chain/delay-tracking columns and `surgery_schedule_delays`.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend surgery_requests status enum & add Doctor cancellation tracking columns
        if (Schema::hasTable('surgery_requests')) {
            DB::statement(
                "ALTER TABLE `surgery_requests` MODIFY `status` ENUM('Pending','Accepted','Returned for Clarification','Rejected','Scheduled','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Pending'"
            );

            Schema::table('surgery_requests', function (Blueprint $table) {
                if (! Schema::hasColumn('surgery_requests', 'cancellation_reason')) {
                    $table->text('cancellation_reason')->nullable()->after('notes');
                }
                if (! Schema::hasColumn('surgery_requests', 'cancelled_by')) {
                    $table->unsignedBigInteger('cancelled_by')->nullable()->after('cancellation_reason');
                    $table->index('cancelled_by', 'idx_surg_req_cancelled_by');
                }
                if (! Schema::hasColumn('surgery_requests', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
                }
                if (! Schema::hasColumn('surgery_requests', 'cancellation_requested_by')) {
                    $table->unsignedBigInteger('cancellation_requested_by')->nullable()->after('cancelled_at');
                }
                if (! Schema::hasColumn('surgery_requests', 'cancellation_requested_at')) {
                    $table->timestamp('cancellation_requested_at')->nullable()->after('cancellation_requested_by');
                }
            });
        }

        // 2. Extend surgery_schedules status enum & add cancellation, postponement, replacement & delay tracking columns
        if (Schema::hasTable('surgery_schedules')) {
            DB::statement(
                "ALTER TABLE `surgery_schedules` MODIFY `status` ENUM('Scheduled','Delayed','In Progress','Completed','Cancelled','Postponed') NOT NULL DEFAULT 'Scheduled'"
            );

            Schema::table('surgery_schedules', function (Blueprint $table) {
                if (! Schema::hasColumn('surgery_schedules', 'replaces_schedule_id')) {
                    $table->unsignedBigInteger('replaces_schedule_id')->nullable()->after('surgery_request_id');
                    $table->index('replaces_schedule_id', 'idx_surg_sched_replaces');
                }
                if (! Schema::hasColumn('surgery_schedules', 'latest_expected_start')) {
                    $table->timestamp('latest_expected_start')->nullable()->after('scheduled_at');
                }
                if (! Schema::hasColumn('surgery_schedules', 'cancellation_reason')) {
                    $table->text('cancellation_reason')->nullable()->after('notes');
                }
                if (! Schema::hasColumn('surgery_schedules', 'cancelled_by')) {
                    $table->unsignedBigInteger('cancelled_by')->nullable()->after('cancellation_reason');
                }
                if (! Schema::hasColumn('surgery_schedules', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
                }
                if (! Schema::hasColumn('surgery_schedules', 'cancellation_snapshot')) {
                    $table->json('cancellation_snapshot')->nullable()->after('cancelled_at');
                }
                if (! Schema::hasColumn('surgery_schedules', 'postponement_reason')) {
                    $table->text('postponement_reason')->nullable()->after('cancellation_snapshot');
                }
                if (! Schema::hasColumn('surgery_schedules', 'postponed_by')) {
                    $table->unsignedBigInteger('postponed_by')->nullable()->after('postponement_reason');
                }
                if (! Schema::hasColumn('surgery_schedules', 'postponed_at')) {
                    $table->timestamp('postponed_at')->nullable()->after('postponed_by');
                }
                if (! Schema::hasColumn('surgery_schedules', 'doctor_cancellation_review_required')) {
                    $table->boolean('doctor_cancellation_review_required')->default(false)->after('postponed_at');
                }
                if (! Schema::hasColumn('surgery_schedules', 'doctor_cancellation_reviewed_by')) {
                    $table->unsignedBigInteger('doctor_cancellation_reviewed_by')->nullable()->after('doctor_cancellation_review_required');
                }
                if (! Schema::hasColumn('surgery_schedules', 'doctor_cancellation_reviewed_at')) {
                    $table->timestamp('doctor_cancellation_reviewed_at')->nullable()->after('doctor_cancellation_reviewed_by');
                }
            });
        }

        // 3. Create surgery_schedule_delays table for immutable chronological delay history
        if (! Schema::hasTable('surgery_schedule_delays')) {
            Schema::create('surgery_schedule_delays', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('surgery_schedule_id');
                $table->unsignedBigInteger('reported_by');
                $table->text('delay_reason');
                $table->timestamp('original_scheduled_at');
                $table->timestamp('previous_expected_start')->nullable();
                $table->timestamp('revised_expected_start');
                $table->string('approval_status_at_report', 32)->nullable();
                $table->timestamp('reported_at');
                $table->timestamps();

                $table->index(['surgery_schedule_id', 'reported_at'], 'idx_surg_delay_sched_reported');
                $table->foreign('surgery_schedule_id', 'fk_surg_delay_schedule')
                    ->references('id')->on('surgery_schedules')
                    ->onDelete('cascade')->onUpdate('cascade');
                $table->foreign('reported_by', 'fk_surg_delay_reporter')
                    ->references('id')->on('users')
                    ->onDelete('restrict')->onUpdate('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('surgery_schedule_delays');

        if (Schema::hasTable('surgery_schedules')) {
            Schema::table('surgery_schedules', function (Blueprint $table) {
                foreach ([
                    'doctor_cancellation_reviewed_at',
                    'doctor_cancellation_reviewed_by',
                    'doctor_cancellation_review_required',
                    'postponed_at',
                    'postponed_by',
                    'postponement_reason',
                    'cancellation_snapshot',
                    'cancelled_at',
                    'cancelled_by',
                    'cancellation_reason',
                    'latest_expected_start',
                    'replaces_schedule_id',
                ] as $col) {
                    if (Schema::hasColumn('surgery_schedules', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('surgery_requests')) {
            Schema::table('surgery_requests', function (Blueprint $table) {
                foreach ([
                    'cancellation_requested_at',
                    'cancellation_requested_by',
                    'cancelled_at',
                    'cancelled_by',
                    'cancellation_reason',
                ] as $col) {
                    if (Schema::hasColumn('surgery_requests', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
