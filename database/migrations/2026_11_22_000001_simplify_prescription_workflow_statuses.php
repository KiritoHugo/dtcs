<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Safely migrate legacy prescription statuses ('Verified', 'Partially Dispensed')
     * into the simplified two-status operational workflow ('Pending', 'Dispensed')
     * while preserving all historical dispensing records and exception statuses.
     */
    public function up(): void
    {
        if (! Schema::hasTable('prescriptions')) {
            return;
        }

        // 1. Migrate legacy 'Verified' and 'Partially Dispensed' prescriptions non-destructively
        $legacyPrescriptions = DB::table('prescriptions')
            ->whereIn('status', ['Verified', 'Partially Dispensed'])
            ->get(['id', 'status']);

        foreach ($legacyPrescriptions as $rx) {
            $totalItems = DB::table('prescription_items')
                ->where('prescription_id', $rx->id)
                ->count();

            $pendingItems = DB::table('prescription_items')
                ->where('prescription_id', $rx->id)
                ->where('status', 'Pending')
                ->count();

            $newStatus = ($totalItems > 0 && $pendingItems === 0) ? 'Dispensed' : 'Pending';

            DB::table('prescriptions')
                ->where('id', $rx->id)
                ->update(['status' => $newStatus]);
        }

        // 2. Align MySQL enum to the simplified operational + exception statuses
        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE `prescriptions` MODIFY COLUMN `status` ENUM('Pending','Dispensed','Cancelled','Rejected','Returned') NOT NULL DEFAULT 'Pending'"
            );
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('prescriptions')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE `prescriptions` MODIFY COLUMN `status` ENUM('Pending','Verified','Partially Dispensed','Dispensed','Cancelled','Rejected','Returned') NOT NULL DEFAULT 'Pending'"
            );
        }
    }
};

