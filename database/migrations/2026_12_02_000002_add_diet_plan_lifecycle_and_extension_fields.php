<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Additively expand diet_plans.status ENUM to support On Hold and Expired while preserving all existing values
        if (DB::getDriverName() === 'mysql' && Schema::hasColumn('diet_plans', 'status')) {
            DB::statement("ALTER TABLE diet_plans MODIFY COLUMN status ENUM('Draft','Active','Revised','On Hold','Completed','Expired','Superseded','Discontinued') NOT NULL DEFAULT 'Active'");
        }

        Schema::table('diet_plans', function (Blueprint $table) {
            if (! Schema::hasColumn('diet_plans', 'original_start_date')) {
                $table->date('original_start_date')->nullable()->after('start_date');
            }
            if (! Schema::hasColumn('diet_plans', 'original_end_date')) {
                $table->date('original_end_date')->nullable()->after('end_date');
            }
            if (! Schema::hasColumn('diet_plans', 'extension_reason')) {
                $table->text('extension_reason')->nullable()->after('original_end_date');
            }
            if (! Schema::hasColumn('diet_plans', 'extended_by')) {
                $table->unsignedBigInteger('extended_by')->nullable()->after('extension_reason');
            }
            if (! Schema::hasColumn('diet_plans', 'extended_at')) {
                $table->timestamp('extended_at')->nullable()->after('extended_by');
            }
            if (! Schema::hasColumn('diet_plans', 'hold_reason')) {
                $table->text('hold_reason')->nullable()->after('extended_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('diet_plans', function (Blueprint $table) {
            $cols = array_filter(
                ['hold_reason', 'extended_at', 'extended_by', 'extension_reason', 'original_end_date', 'original_start_date'],
                fn (string $c) => Schema::hasColumn('diet_plans', $c)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
