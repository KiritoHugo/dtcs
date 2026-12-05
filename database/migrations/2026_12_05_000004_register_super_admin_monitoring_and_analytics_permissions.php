<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $permissions = [
            [
                'slug'        => 'monitoring.subsystems.view',
                'name'        => 'View Subsystem Health Monitoring',
                'module'      => 'System Monitoring',
                'description' => 'View technical health and availability checks across DTCS subsystems.',
            ],
            [
                'slug'        => 'monitoring.performance.view',
                'name'        => 'View System Performance',
                'module'      => 'System Monitoring',
                'description' => 'View application performance, request latency, error rates, and server resources.',
            ],
            [
                'slug'        => 'monitoring.database.view',
                'name'        => 'View Database Monitoring',
                'module'      => 'System Monitoring',
                'description' => 'View read-only database engine status, size, table counts, and connection health.',
            ],
            [
                'slug'        => 'monitoring.integrations.view',
                'name'        => 'View Integration Monitoring',
                'module'      => 'System Monitoring',
                'description' => 'View external integration connectivity, HTTP response health, and synchronization status.',
            ],
            [
                'slug'        => 'analytics.system.view',
                'name'        => 'View System Analytics',
                'module'      => 'Monitoring & Audit',
                'description' => 'View platform-level system analytics, login statistics, and error trends.',
            ],
            [
                'slug'        => 'settings.system.manage',
                'name'        => 'Manage System Settings',
                'module'      => 'System & Security',
                'description' => 'Configure centralized DTCS branding, session lock, OTP policy, and general preferences.',
            ],
            [
                'slug'        => 'backup.download',
                'name'        => 'Download Backup Files',
                'module'      => 'System & Security',
                'description' => 'Download verified backup archives from protected server storage.',
            ],
            [
                'slug'        => 'backup.restore',
                'name'        => 'Restore Database Backups',
                'module'      => 'System & Security',
                'description' => 'Validate and execute confirmed backup restorations.',
            ],
        ];

        $superAdminRoleId = DB::table('roles')->where('slug', 'super_admin')->value('id');

        foreach ($permissions as $perm) {
            $existingId = DB::table('permissions')->where('slug', $perm['slug'])->value('id');

            if (! $existingId) {
                $existingId = DB::table('permissions')->insertGetId([
                    'name'       => $perm['name'],
                    'slug'       => $perm['slug'],
                    'module'     => $perm['module'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if ($superAdminRoleId) {
                $existsPivot = DB::table('permission_role')
                    ->where('role_id', $superAdminRoleId)
                    ->where('permission_id', $existingId)
                    ->exists();

                if (! $existsPivot) {
                    DB::table('permission_role')->insert([
                        'role_id'       => $superAdminRoleId,
                        'permission_id' => $existingId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Additive RBAC registration — preserve permissions on rollback to avoid breaking audit references.
    }
};
