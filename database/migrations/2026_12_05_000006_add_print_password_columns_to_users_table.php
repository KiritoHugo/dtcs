<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'print_password')) {
                $table->string('print_password')->nullable()->after('password');
            }
            if (! Schema::hasColumn('users', 'print_password_must_change')) {
                $table->boolean('print_password_must_change')->default(true)->after('print_password');
            }
            if (! Schema::hasColumn('users', 'print_password_updated_at')) {
                $table->timestamp('print_password_updated_at')->nullable()->after('print_password_must_change');
            }
            if (! Schema::hasColumn('users', 'print_password_reset_by')) {
                $table->unsignedBigInteger('print_password_reset_by')->nullable()->after('print_password_updated_at');
                $table->foreign('print_password_reset_by')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            }
        });

        // Backfill every existing user with an independent hashed default Print Password ('password')
        // and flag print_password_must_change = true so first use enforces a personal password change.
        $now = now();
        $initializedCount = 0;

        DB::table('users')
            ->whereNull('print_password')
            ->select('id')
            ->orderBy('id')
            ->chunk(100, function ($rows) use ($now, &$initializedCount) {
                foreach ($rows as $row) {
                    DB::table('users')
                        ->where('id', $row->id)
                        ->update([
                            'print_password'             => Hash::make('password'),
                            'print_password_must_change' => true,
                            'print_password_updated_at'  => $now,
                        ]);
                    $initializedCount++;
                }
            });

        if ($initializedCount > 0 && Schema::hasTable('activity_logs')) {
            DB::table('activity_logs')->insert([
                'user_id'           => null,
                'actor_role'        => 'System',
                'actor_type'        => 'system',
                'action'            => 'Print Password Default Initialized',
                'module'            => 'Security',
                'activity_category' => 'Security',
                'description'       => "Initialized independent default Print Password hashes for {$initializedCount} existing DTCS user account(s) with mandatory first-use change enabled.",
                'severity'          => 'INFO',
                'result'            => 'SUCCESS',
                'logged_at'         => $now,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'print_password_reset_by')) {
                try {
                    $table->dropForeign(['print_password_reset_by']);
                } catch (\Throwable $e) {
                    // Ignore if FK already absent
                }
                $table->dropColumn('print_password_reset_by');
            }
            if (Schema::hasColumn('users', 'print_password_updated_at')) {
                $table->dropColumn('print_password_updated_at');
            }
            if (Schema::hasColumn('users', 'print_password_must_change')) {
                $table->dropColumn('print_password_must_change');
            }
            if (Schema::hasColumn('users', 'print_password')) {
                $table->dropColumn('print_password');
            }
        });
    }
};
