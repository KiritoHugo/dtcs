<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive migration for Doctor's Submit Surgery Request form improvements.
 *
 * Adds:
 *  - `clinical_indication` (text, nullable for legacy record compatibility; required in validation)
 *  - `requested_surgery_date` (date, nullable — Doctor's preferred date, strictly separate from surgery_schedules.scheduled_at)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('surgery_requests')) {
            return;
        }

        Schema::table('surgery_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('surgery_requests', 'clinical_indication')) {
                $table->text('clinical_indication')->nullable()->after('diagnosis');
            }
            if (! Schema::hasColumn('surgery_requests', 'requested_surgery_date')) {
                $table->date('requested_surgery_date')->nullable()->after('requested_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('surgery_requests')) {
            return;
        }

        Schema::table('surgery_requests', function (Blueprint $table) {
            if (Schema::hasColumn('surgery_requests', 'requested_surgery_date')) {
                $table->dropColumn('requested_surgery_date');
            }
            if (Schema::hasColumn('surgery_requests', 'clinical_indication')) {
                $table->dropColumn('clinical_indication');
            }
        });
    }
};
