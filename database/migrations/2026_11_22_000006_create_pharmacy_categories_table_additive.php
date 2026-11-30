<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pharmacy_categories')) {
            Schema::create('pharmacy_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->timestamps();
            });
        }

        // Seed existing distinct categories from `pharmacy_products` plus baseline categories (case-insensitive dedupe)
        $seedNames = [
            'Allergy',
            'Best Seller',
            'Cough & Cold',
            'Default',
            'Gastro / Stomach',
            'Others / Special',
            'Vitamins & Supplements',
        ];

        if (Schema::hasTable('pharmacy_products')) {
            $existingProdCats = DB::table('pharmacy_products')
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->distinct()
                ->pluck('category')
                ->all();

            $seedNames = array_merge($seedNames, $existingProdCats);
        }

        $now  = now();
        $seen = DB::table('pharmacy_categories')
            ->pluck('name')
            ->map(fn ($n) => strtolower(trim((string) $n)))
            ->flip()
            ->all();

        foreach ($seedNames as $rawName) {
            $clean = trim((string) $rawName);
            if ($clean === '') {
                continue;
            }
            $lower = strtolower($clean);
            if (isset($seen[$lower])) {
                continue;
            }
            DB::table('pharmacy_categories')->insert([
                'name'       => $clean,
                'is_active'  => true,
                'created_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $seen[$lower] = true;
        }
    }

    public function down(): void
    {
        // Strictly additive migration per DTCS database safety rules.
    }
};
