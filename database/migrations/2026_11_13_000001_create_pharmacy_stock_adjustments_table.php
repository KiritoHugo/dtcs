<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pharmacy_stock_adjustments')) {
            Schema::create('pharmacy_stock_adjustments', function (Blueprint $table) {
                $table->id();
                $table->string('adjustment_no', 64)->unique();
                $table->string('medicine_code', 64)->nullable()->index();
                $table->string('medication_name', 255)->index();
                $table->string('lot_number', 100)->nullable();
                $table->date('expiry_date')->nullable();
                $table->string('adjustment_type', 64)->default('Restock / Delivery');
                $table->integer('quantity_delta');
                $table->integer('previous_quantity')->nullable();
                $table->integer('new_quantity')->nullable();
                $table->text('reason')->nullable();
                $table->unsignedBigInteger('adjusted_by')->nullable()->index();
                $table->timestamp('adjusted_at')->useCurrent()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_stock_adjustments');
    }
};

