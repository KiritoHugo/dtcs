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
            if (! Schema::hasColumn('pharmacy_order_requests', 'idempotency_key')) {
                $table->string('idempotency_key', 128)->nullable();
            }
            if (! Schema::hasColumn('pharmacy_order_requests', 'integration_attempts')) {
                $table->unsignedInteger('integration_attempts')->default(0);
            }
            if (! Schema::hasColumn('pharmacy_order_requests', 'last_integration_attempt_at')) {
                $table->timestamp('last_integration_attempt_at')->nullable();
            }
            if (! Schema::hasColumn('pharmacy_order_requests', 'integration_acknowledged_at')) {
                $table->timestamp('integration_acknowledged_at')->nullable();
            }
            if (! Schema::hasColumn('pharmacy_order_requests', 'last_integration_http_status')) {
                $table->unsignedSmallInteger('last_integration_http_status')->nullable();
            }
        });

        $this->addIndexIfMissing(
            'pharmacy_order_requests',
            'pharmacy_order_requests_idempotency_key_unique',
            'UNIQUE KEY `pharmacy_order_requests_idempotency_key_unique` (`idempotency_key`)'
        );

        $this->addIndexIfMissing(
            'pharmacy_order_requests',
            'pharmacy_order_requests_integration_status_index',
            'KEY `pharmacy_order_requests_integration_status_index` (`integration_status`)'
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
