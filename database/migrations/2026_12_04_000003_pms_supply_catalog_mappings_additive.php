<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pharmacy_supply_catalog_mappings')) {
            return;
        }

        Schema::create('pharmacy_supply_catalog_mappings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pharmacy_product_id');
            $table->string('pms_medicine_code', 64);
            $table->string('receiver_sku', 128);
            $table->string('receiver_item_id', 128)->nullable();
            $table->string('receiver_product_name', 255)->nullable();
            $table->string('receiver_unit', 64)->nullable();
            $table->string('mapping_source', 32)->default('manual');
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('mapped_by')->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamps();

            $table->unique('pharmacy_product_id', 'pms_supply_catalog_mappings_product_unique');
            $table->index('pms_medicine_code', 'pms_supply_catalog_mappings_pms_code_index');
            $table->index('receiver_sku', 'pms_supply_catalog_mappings_receiver_sku_index');

            $table->foreign('pharmacy_product_id', 'fk_pscm_product_id')
                ->references('id')->on('pharmacy_products')->onDelete('cascade');
            $table->foreign('mapped_by', 'fk_pscm_mapped_by')
                ->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        // Strictly additive — never drop tables automatically.
    }
};
