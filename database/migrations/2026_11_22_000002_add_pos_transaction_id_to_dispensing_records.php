<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dispensing_records') && ! Schema::hasColumn('dispensing_records', 'pharmacy_pos_transaction_id')) {
            Schema::table('dispensing_records', function (Blueprint $table) {
                $table->unsignedBigInteger('pharmacy_pos_transaction_id')
                      ->nullable()
                      ->after('prescription_item_id')
                      ->index();

                if (Schema::hasTable('pharmacy_pos_transactions')) {
                    $table->foreign('pharmacy_pos_transaction_id', 'fk_dispensing_records_pos_txn')
                          ->references('id')
                          ->on('pharmacy_pos_transactions')
                          ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('dispensing_records') && Schema::hasColumn('dispensing_records', 'pharmacy_pos_transaction_id')) {
            Schema::table('dispensing_records', function (Blueprint $table) {
                try {
                    $table->dropForeign('fk_dispensing_records_pos_txn');
                } catch (\Throwable $e) {
                    // Foreign key may not exist in all environments
                }
                $table->dropColumn('pharmacy_pos_transaction_id');
            });
        }
    }
};

