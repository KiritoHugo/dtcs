<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lab_specimen_inspections') && ! Schema::hasColumn('lab_specimen_inspections', 'specific_checks')) {
            Schema::table('lab_specimen_inspections', function (Blueprint $table) {
                $table->json('specific_checks')->nullable()->after('condition_acceptable');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lab_specimen_inspections') && Schema::hasColumn('lab_specimen_inspections', 'specific_checks')) {
            Schema::table('lab_specimen_inspections', function (Blueprint $table) {
                $table->dropColumn('specific_checks');
            });
        }
    }
};
