<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Consolidates separate Radiologic Technologist (`rad-tech`) and Radiologist (`radiologist`)
 * roles into ONE unified `radiology` role and adds non-destructive audit/workflow columns
 * for scheduling, examination execution, and report technique.
 *
 * Strictly non-destructive:
 * - Preserves all existing users, historical role rows, radiology requests, images, reports, and audit logs.
 * - Reassigns primary Radiologist account(s) (e.g., User ID 5 — Dr. Ana Lim) to `radiology`.
 * - Disables former separate `rad-tech`-only account(s) (e.g., User ID 4 — Jose Reyes) via `is_active = false`
 *   without deleting user records or breaking foreign keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Strictly additive workflow & clinical columns on RIS tables
        if (Schema::hasTable('radiology_requests')) {
            Schema::table('radiology_requests', function (Blueprint $table) {
                if (! Schema::hasColumn('radiology_requests', 'scheduled_by')) {
                    $table->unsignedBigInteger('scheduled_by')->nullable();
                }
                if (! Schema::hasColumn('radiology_requests', 'started_at')) {
                    $table->timestamp('started_at')->nullable();
                }
                if (! Schema::hasColumn('radiology_requests', 'started_by')) {
                    $table->unsignedBigInteger('started_by')->nullable();
                }
                if (! Schema::hasColumn('radiology_requests', 'completed_by')) {
                    $table->unsignedBigInteger('completed_by')->nullable();
                }
            });
        }

        if (Schema::hasTable('radiology_reports')) {
            Schema::table('radiology_reports', function (Blueprint $table) {
                if (! Schema::hasColumn('radiology_reports', 'technique')) {
                    $table->text('technique')->nullable();
                }
            });
        }

        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('permission_role')) {
            return;
        }

        $now = now();

        // 2. Create or update the unified `radiology` role
        $radiologyRoleId = DB::table('roles')->where('slug', 'radiology')->value('id');
        if (! $radiologyRoleId) {
            $radiologyRoleId = DB::table('roles')->insertGetId([
                'name'            => 'Radiology',
                'slug'            => 'radiology',
                'dashboard_route' => 'radiology.dashboard',
                'description'     => 'Complete RIS workflow: imaging requests, scheduling, examination execution, image upload, diagnostic reporting, approval, and release',
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        } else {
            DB::table('roles')->where('id', $radiologyRoleId)->update([
                'name'            => 'Radiology',
                'dashboard_route' => 'radiology.dashboard',
                'updated_at'      => $now,
            ]);
        }

        // 3. Ensure all consolidated RIS permissions exist
        $risPermissions = [
            ['slug' => 'ris.requests.view',       'name' => 'View Imaging Requests',                   'module' => 'Radiology'],
            ['slug' => 'ris.procedures.manage',   'name' => 'Manage Imaging Procedures',               'module' => 'Radiology'],
            ['slug' => 'ris.images.upload',       'name' => 'Upload Radiology Images',                 'module' => 'Radiology'],
            ['slug' => 'ris.images.view',         'name' => 'View & Download Radiology Images',        'module' => 'Radiology'],
            ['slug' => 'ris.reports.prepare',     'name' => 'Prepare & Edit Draft Radiology Reports',  'module' => 'Radiology'],
            ['slug' => 'ris.reports.review',      'name' => 'Review & Return Radiology Reports',       'module' => 'Radiology'],
            ['slug' => 'ris.reports.delete',      'name' => 'Delete Draft Radiology Reports',          'module' => 'Radiology'],
            ['slug' => 'ris.reports.approve',     'name' => 'Approve Radiology Reports',               'module' => 'Radiology'],
            ['slug' => 'ris.reports.release',     'name' => 'Release Radiology Report',                'module' => 'Radiology'],
            ['slug' => 'ris.reports.print',       'name' => 'Print Authorized Radiology Reports',      'module' => 'Radiology'],
            ['slug' => 'ris.analytics.view',      'name' => 'View RIS Analytics & Reports',            'module' => 'Radiology'],
            ['slug' => 'ris.catalog.view',        'name' => 'View Radiology Service Catalog',          'module' => 'Radiology'],
            ['slug' => 'ris.resources.view',      'name' => 'View Radiology Resource Monitoring',      'module' => 'Radiology'],
            ['slug' => 'diagnostics.results.view','name' => 'View Diagnostic Results',                 'module' => 'Clinical Care'],
        ];

        $permIdMap = [];
        foreach ($risPermissions as $perm) {
            $id = DB::table('permissions')->where('slug', $perm['slug'])->value('id');
            if (! $id) {
                $id = DB::table('permissions')->insertGetId([
                    'name'       => $perm['name'],
                    'slug'       => $perm['slug'],
                    'module'     => $perm['module'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $permIdMap[$perm['slug']] = $id;
        }

        // Bind all consolidated RIS permissions to the `radiology` role
        foreach ($permIdMap as $permId) {
            DB::table('permission_role')->insertOrIgnore([
                'permission_id' => $permId,
                'role_id'       => $radiologyRoleId,
            ]);
        }

        // Grant read-only oversight permissions to admin / super_admin and viewing permissions to doctor
        $adminSlugs = ['ris.requests.view', 'ris.images.view', 'ris.reports.print', 'ris.analytics.view', 'ris.catalog.view', 'ris.resources.view'];
        foreach (['admin', 'super_admin'] as $adminRoleSlug) {
            $rId = DB::table('roles')->where('slug', $adminRoleSlug)->value('id');
            if ($rId) {
                foreach ($adminSlugs as $pSlug) {
                    if (isset($permIdMap[$pSlug])) {
                        DB::table('permission_role')->insertOrIgnore([
                            'permission_id' => $permIdMap[$pSlug],
                            'role_id'       => $rId,
                        ]);
                    }
                }
            }
        }

        $doctorRoleId = DB::table('roles')->where('slug', 'doctor')->value('id');
        if ($doctorRoleId) {
            foreach (['ris.images.view', 'ris.reports.print', 'ris.analytics.view'] as $pSlug) {
                if (isset($permIdMap[$pSlug])) {
                    DB::table('permission_role')->insertOrIgnore([
                        'permission_id' => $permIdMap[$pSlug],
                        'role_id'       => $doctorRoleId,
                    ]);
                }
            }
        }

        if (! Schema::hasTable('users') || ! Schema::hasTable('role_user')) {
            return;
        }

        // 4. Consolidate existing `radiologist` accounts (e.g., User ID 5 — Dr. Ana Lim) -> `radiology`
        $radiologistRoleId = DB::table('roles')->where('slug', 'radiologist')->value('id');
        $radTechRoleId     = DB::table('roles')->where('slug', 'rad-tech')->value('id');

        if ($radiologistRoleId) {
            $radiologistUserIds = DB::table('role_user')
                ->where('role_id', $radiologistRoleId)
                ->pluck('user_id');

            foreach ($radiologistUserIds as $uid) {
                DB::table('role_user')->insertOrIgnore([
                    'user_id' => $uid,
                    'role_id' => $radiologyRoleId,
                ]);
                DB::table('role_user')
                    ->where('user_id', $uid)
                    ->where('role_id', $radiologistRoleId)
                    ->delete();
                DB::table('users')
                    ->where('id', $uid)
                    ->update(['department' => 'Radiology', 'updated_at' => $now]);
            }
        }

        // 5. Disable former separate `rad-tech`-only accounts (e.g., User ID 4 — Jose Reyes)
        //    preserving user record, FKs, uploaded image references, and audit history.
        if ($radTechRoleId) {
            $radTechUserIds = DB::table('role_user')
                ->where('role_id', $radTechRoleId)
                ->pluck('user_id');

            $protectedRoleIds = DB::table('roles')
                ->whereIn('slug', ['super_admin', 'admin', 'doctor', 'radiology'])
                ->pluck('id')
                ->all();

            foreach ($radTechUserIds as $uid) {
                $hasOtherActiveRole = ! empty($protectedRoleIds)
                    && DB::table('role_user')
                        ->where('user_id', $uid)
                        ->whereIn('role_id', $protectedRoleIds)
                        ->exists();

                if (! $hasOtherActiveRole) {
                    DB::table('users')
                        ->where('id', $uid)
                        ->update([
                            'is_active'  => 0,
                            'updated_at' => $now,
                        ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Strictly non-destructive — never drop columns, roles, or user records automatically.
    }
};
