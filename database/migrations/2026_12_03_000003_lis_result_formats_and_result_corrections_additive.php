<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * LIS: Test-specific result formats + auditable correction of released results (additive & reversible).
 *
 *  - lab_tests.qualitative_options   : approved qualitative values for tests whose result_type = 'Qualitative'.
 *  - lab_result_corrections          : immutable history of corrections to RELEASED results
 *                                      (original value/attribution preserved; corrected value, reason, user, timestamp).
 *  - Permission `lis.results.correct`: granted only to roles that already hold release authority (`lis.results.release`).
 *
 * No existing result, status, or attribution data is modified or removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lab_tests') && ! Schema::hasColumn('lab_tests', 'qualitative_options')) {
            Schema::table('lab_tests', function (Blueprint $table) {
                $table->json('qualitative_options')->nullable()->after('result_type');
            });
        }

        if (! Schema::hasTable('lab_result_corrections')) {
            Schema::create('lab_result_corrections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lab_result_id')->constrained('lab_results')->cascadeOnDelete();

                // Original (pre-correction) snapshot — never overwritten
                $table->string('original_value', 255)->nullable();
                $table->text('original_remarks')->nullable();
                $table->string('original_status', 20)->nullable();
                $table->foreignId('original_validated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('original_validated_at')->nullable();
                $table->foreignId('original_released_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('original_released_at')->nullable();

                // Corrected values
                $table->string('corrected_value', 255)->nullable();
                $table->text('corrected_remarks')->nullable();

                $table->text('reason');
                $table->foreignId('corrected_by')->constrained('users')->restrictOnDelete();
                $table->timestamp('corrected_at');
                $table->timestamps();

                $table->index(['lab_result_id', 'corrected_at'], 'idx_lab_result_corr_result_time');
            });
        }

        $this->seedCorrectionPermission();
        $this->configureKnownQualitativeCatalogEntries();
    }

    /**
     * Approved qualitative values for the existing serology assays, derived from their own approved
     * normal_range in the Test Catalog (Negative / Non-reactive). Only filled when not yet configured.
     * Urine Culture & Sensitivity is a narrative report (organism / colony count / sensitivity) and is flagged
     * for laboratory review rather than constrained to an invented value list.
     */
    protected function configureKnownQualitativeCatalogEntries(): void
    {
        if (! Schema::hasTable('lab_tests') || ! Schema::hasColumn('lab_tests', 'qualitative_options')) {
            return;
        }

        $configs = [
            'NS1'   => ['Positive', 'Negative'],
            'HBSAG' => ['Reactive', 'Non-reactive'],
            'HIV'   => ['Reactive', 'Non-reactive'],
        ];

        foreach ($configs as $code => $options) {
            DB::table('lab_tests')
                ->where('code', $code)
                ->where('result_type', 'Qualitative')
                ->whereNull('qualitative_options')
                ->update(['qualitative_options' => json_encode($options), 'updated_at' => now()]);
        }

        DB::table('lab_tests')
            ->where('code', 'UCS')
            ->where('result_type', 'Qualitative')
            ->whereNull('qualitative_options')
            ->update(['result_type' => 'Text / Narrative', 'updated_at' => now()]);
    }

    protected function seedCorrectionPermission(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles') || ! Schema::hasTable('permission_role')) {
            return;
        }

        $now = now();
        $perm = DB::table('permissions')->where('slug', 'lis.results.correct')->first();
        $permId = $perm
            ? $perm->id
            : DB::table('permissions')->insertGetId([
                'name'       => 'Correct Released Laboratory Results',
                'slug'       => 'lis.results.correct',
                'module'     => 'Laboratory',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        $releasePerm = DB::table('permissions')->where('slug', 'lis.results.release')->first();
        if (! $releasePerm) {
            return;
        }

        $roleIds = DB::table('permission_role')->where('permission_id', $releasePerm->id)->pluck('role_id');
        foreach ($roleIds as $roleId) {
            $exists = DB::table('permission_role')->where('role_id', $roleId)->where('permission_id', $permId)->exists();
            if (! $exists) {
                DB::table('permission_role')->insert(['role_id' => $roleId, 'permission_id' => $permId]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_result_corrections');

        if (Schema::hasTable('lab_tests') && Schema::hasColumn('lab_tests', 'qualitative_options')) {
            Schema::table('lab_tests', function (Blueprint $table) {
                $table->dropColumn('qualitative_options');
            });
        }

        $perm = DB::table('permissions')->where('slug', 'lis.results.correct')->first();
        if ($perm) {
            DB::table('permission_role')->where('permission_id', $perm->id)->delete();
            DB::table('permissions')->where('id', $perm->id)->delete();
        }
    }
};
