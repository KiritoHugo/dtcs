<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend activity_logs additively for role-at-event, actor type, category, diffs, and user agent
        if (Schema::hasTable('activity_logs')) {
            Schema::table('activity_logs', function (Blueprint $table) {
                if (! Schema::hasColumn('activity_logs', 'actor_role')) {
                    $table->string('actor_role', 80)->nullable()->after('user_id');
                }
                if (! Schema::hasColumn('activity_logs', 'actor_type')) {
                    $table->string('actor_type', 20)->default('user')->after('actor_role');
                }
                if (! Schema::hasColumn('activity_logs', 'activity_category')) {
                    $table->string('activity_category', 60)->nullable()->after('module');
                }
                if (! Schema::hasColumn('activity_logs', 'previous_value')) {
                    $table->json('previous_value')->nullable()->after('description');
                }
                if (! Schema::hasColumn('activity_logs', 'new_value')) {
                    $table->json('new_value')->nullable()->after('previous_value');
                }
                if (! Schema::hasColumn('activity_logs', 'user_agent')) {
                    $table->string('user_agent', 500)->nullable()->after('ip_address');
                }
            });
        }

        // 2. Subsystem Health Checks history table
        if (! Schema::hasTable('subsystem_health_checks')) {
            Schema::create('subsystem_health_checks', function (Blueprint $table) {
                $table->id();
                $table->string('subsystem_code', 20)->index();
                $table->string('subsystem_name', 120);
                $table->string('status', 20)->index(); // Operational, Degraded, Unavailable, Unknown
                $table->boolean('app_connected')->default(false);
                $table->boolean('db_connected')->nullable();
                $table->unsignedInteger('response_time_ms')->nullable();
                $table->text('error_message')->nullable();
                $table->json('details')->nullable();
                $table->timestamp('checked_at')->index();
                $table->unsignedBigInteger('checked_by')->nullable();
                $table->timestamps();

                $table->index(['subsystem_code', 'checked_at']);
            });
        }

        // 3. Real HTTP Request & Error Telemetry (lightweight append-only metrics for Performance & Analytics)
        if (! Schema::hasTable('system_request_metrics')) {
            Schema::create('system_request_metrics', function (Blueprint $table) {
                $table->id();
                $table->string('method', 10);
                $table->string('path', 255);
                $table->string('route_name', 150)->nullable()->index();
                $table->unsignedSmallInteger('status_code')->index();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->boolean('is_error')->default(false)->index();
                $table->string('error_category', 60)->nullable()->index();
                $table->string('error_message', 500)->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('recorded_at')->index();
            });
        }

        // 4. Extend backup_runs additively for encryption, clinical files, integrity verification & downloads
        if (Schema::hasTable('backup_runs')) {
            Schema::table('backup_runs', function (Blueprint $table) {
                if (! Schema::hasColumn('backup_runs', 'backup_scope')) {
                    $table->string('backup_scope', 30)->default('database')->after('trigger_type');
                }
                if (! Schema::hasColumn('backup_runs', 'is_encrypted')) {
                    $table->boolean('is_encrypted')->default(false)->after('backup_scope');
                }
                if (! Schema::hasColumn('backup_runs', 'includes_clinical_files')) {
                    $table->boolean('includes_clinical_files')->default(false)->after('is_encrypted');
                }
                if (! Schema::hasColumn('backup_runs', 'clinical_files_count')) {
                    $table->unsignedInteger('clinical_files_count')->default(0)->after('includes_clinical_files');
                }
                if (! Schema::hasColumn('backup_runs', 'storage_disk')) {
                    $table->string('storage_disk', 50)->default('local')->after('file_path');
                }
                if (! Schema::hasColumn('backup_runs', 'verified_at')) {
                    $table->timestamp('verified_at')->nullable()->after('checksum_sha256');
                }
                if (! Schema::hasColumn('backup_runs', 'verification_status')) {
                    $table->string('verification_status', 30)->nullable()->after('verified_at');
                }
                if (! Schema::hasColumn('backup_runs', 'download_count')) {
                    $table->unsignedInteger('download_count')->default(0)->after('pruned_at');
                }
                if (! Schema::hasColumn('backup_runs', 'last_downloaded_at')) {
                    $table->timestamp('last_downloaded_at')->nullable()->after('download_count');
                }
            });
        }

        // 5. Backup Restorations audit & history table
        if (! Schema::hasTable('backup_restorations')) {
            Schema::create('backup_restorations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('backup_run_id')->constrained('backup_runs')->cascadeOnDelete();
                $table->string('status', 30)->index(); // validating, running, completed, failed, blocked
                $table->unsignedBigInteger('confirmed_by')->nullable();
                $table->string('confirmation_phrase', 120)->nullable();
                $table->text('reason')->nullable();
                $table->boolean('pre_restore_checksum_valid')->default(false);
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->text('error_summary')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Additive migration — non-destructive down intentionally preserves production audit/backup history.
    }
};
