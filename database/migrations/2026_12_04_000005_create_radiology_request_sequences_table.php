<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Strictly additive migration creating the atomic per-year sequence table
 * `radiology_request_sequences` to prevent request_no collisions under
 * deletions or concurrent Doctor radiology order submissions.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('radiology_request_sequences')) {
            Schema::create('radiology_request_sequences', function (Blueprint $table) {
                $table->unsignedSmallInteger('year')->primary();
                $table->unsignedInteger('last_number')->default(0);
                $table->timestamp('updated_at')->nullable();
            });
        }

        // Seed current per-year high-water marks from existing RR-YYYY-NNNN rows (idempotent)
        $rows = DB::table('radiology_requests')
            ->selectRaw("CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(request_no, '-', 2), '-', -1) AS UNSIGNED) AS yr, MAX(CAST(SUBSTRING_INDEX(request_no, '-', -1) AS UNSIGNED)) AS max_seq")
            ->where('request_no', 'like', 'RR-%-%')
            ->groupBy('yr')
            ->get();

        foreach ($rows as $row) {
            $yr = (int) $row->yr;
            $maxSeq = (int) $row->max_seq;
            if ($yr >= 2000 && $yr <= 2100) {
                DB::table('radiology_request_sequences')->upsert(
                    [
                        'year'        => $yr,
                        'last_number' => $maxSeq,
                        'updated_at'  => now(),
                    ],
                    ['year'],
                    [
                        'last_number' => DB::raw('GREATEST(last_number, VALUES(last_number))'),
                        'updated_at'  => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: preserve sequence state on rollback.
    }
};
