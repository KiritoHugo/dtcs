<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pharmacy_order_requests')) {
            return;
        }

        Schema::table('pharmacy_order_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('pharmacy_order_requests', 'external_requisition_number')) {
                $table->string('external_requisition_number', 128)->nullable();
            }
            if (! Schema::hasColumn('pharmacy_order_requests', 'external_subsystem_status')) {
                $table->string('external_subsystem_status', 64)->nullable();
            }
            if (! Schema::hasColumn('pharmacy_order_requests', 'external_status_synced_at')) {
                $table->timestamp('external_status_synced_at')->nullable();
            }
            if (! Schema::hasColumn('pharmacy_order_requests', 'external_acknowledged_at')) {
                $table->timestamp('external_acknowledged_at')->nullable();
            }
        });

        $this->addIndexIfMissing(
            'pharmacy_order_requests',
            'pharmacy_order_requests_external_requisition_number_index',
            'KEY `pharmacy_order_requests_external_requisition_number_index` (`external_requisition_number`)'
        );

        $this->addIndexIfMissing(
            'pharmacy_order_requests',
            'pharmacy_order_requests_external_subsystem_status_index',
            'KEY `pharmacy_order_requests_external_subsystem_status_index` (`external_subsystem_status`)'
        );
    }

    public function down(): void
    {
        // Strictly additive — never drop columns or indexes automatically.
    }

    protected function addIndexIfMissing(string $table, string $indexName, string $clause): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $exists = DB::selectOne(
            'SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
            [$table, $indexName]
        );

        if (! $exists) {
            DB::statement("ALTER TABLE `{$table}` ADD {$clause}");
        }
    }
};
