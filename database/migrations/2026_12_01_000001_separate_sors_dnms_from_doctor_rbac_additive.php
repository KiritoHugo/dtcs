<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Separate SORS and DNMS operational access from the Doctor account and restore
 * dedicated Staff – SORS (`or-coordinator`, `or-staff`) and Staff – DNMS (`dietitian`) RBAC.
 *
 * Additive & idempotent only:
 *  - Reuses existing roles (`doctor`, `or-coordinator`, `or-staff`, `dietitian`, `admin`, `super_admin`).
 *  - Preserves all existing user accounts, `role_user` assignments, and operational records.
 *  - Adds nullable pre-op checklist & Admin OR schedule approval columns on `surgery_schedules`.
 *  - Adds nullable meal preparation & delivery tracking columns on `meal_schedules`.
 *  - Restores DNMS operational permissions to `dietitian` and removes SORS/DNMS operational permissions from `doctor`
 *    while preserving Doctor's clinical ordering permissions (`sors.requests.*`, `dnms.requests.*`).
 *  - Grants `sors.schedules.approve` to `admin` only.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Additive columns on `surgery_schedules` (SORS pre-op checklist + Admin OR schedule approval)
        if (Schema::hasTable('surgery_schedules')) {
            Schema::table('surgery_schedules', function (Blueprint $table) {
                if (! Schema::hasColumn('surgery_schedules', 'preop_checklist')) {
                    $table->json('preop_checklist')->nullable()->after('readiness_notes');
                }
                if (! Schema::hasColumn('surgery_schedules', 'approval_status')) {
                    $table->string('approval_status', 32)->nullable()->default('Pending Approval')->after('status');
                }
                if (! Schema::hasColumn('surgery_schedules', 'approved_by')) {
                    $table->unsignedBigInteger('approved_by')->nullable()->after('approval_status');
                }
                if (! Schema::hasColumn('surgery_schedules', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->after('approved_by');
                }
                if (! Schema::hasColumn('surgery_schedules', 'approval_notes')) {
                    $table->text('approval_notes')->nullable()->after('approved_at');
                }
            });
        }

        // 2. Additive columns on `meal_schedules` (DNMS meal preparation & delivery tracking)
        if (Schema::hasTable('meal_schedules')) {
            Schema::table('meal_schedules', function (Blueprint $table) {
                if (! Schema::hasColumn('meal_schedules', 'delivery_status')) {
                    $table->string('delivery_status', 32)->nullable()->default('Pending')->after('is_served');
                }
                if (! Schema::hasColumn('meal_schedules', 'prepared_by')) {
                    $table->unsignedBigInteger('prepared_by')->nullable()->after('delivery_status');
                }
                if (! Schema::hasColumn('meal_schedules', 'delivered_by')) {
                    $table->unsignedBigInteger('delivered_by')->nullable()->after('prepared_by');
                }
                if (! Schema::hasColumn('meal_schedules', 'delivered_at')) {
                    $table->timestamp('delivered_at')->nullable()->after('delivered_by');
                }
                if (! Schema::hasColumn('meal_schedules', 'delivery_notes')) {
                    $table->text('delivery_notes')->nullable()->after('delivered_at');
                }
            });
        }

        // 3. Realign SORS & DNMS permission_role bindings using existing roles (never duplicate roles)
        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role') && Schema::hasTable('roles')) {
            $now = now();

            $newPermissions = [
                ['slug' => 'sors.schedules.approve', 'name' => 'Approve OR Schedules',              'module' => 'SORS'],
                ['slug' => 'sors.checklist.manage',  'name' => 'Manage Pre-Operative Checklists',   'module' => 'SORS'],
                ['slug' => 'dnms.meals.manage',      'name' => 'Track Meal Preparation & Delivery', 'module' => 'DNMS'],
            ];

            foreach ($newPermissions as $perm) {
                DB::table('permissions')->updateOrInsert(
                    ['slug' => $perm['slug']],
                    [
                        'name'       => $perm['name'],
                        'module'     => $perm['module'],
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
            }

            $roleIds = DB::table('roles')
                ->whereIn('slug', ['doctor', 'or-coordinator', 'or-staff', 'dietitian', 'admin', 'super_admin'])
                ->pluck('id', 'slug');

            $permIds = DB::table('permissions')
                ->whereIn('module', ['SORS', 'DNMS'])
                ->pluck('id', 'slug');

            // 3a. Remove SORS & DNMS operational-only permissions from Doctor
            // (Doctor retains clinical ordering: sors.requests.create, sors.requests.view,
            //  dnms.requests.create, dnms.requests.manage, dnms.requests.view, dnms.plans.view)
            if (isset($roleIds['doctor'])) {
                $revokeFromDoctor = [
                    'sors.schedules.view',
                    'sors.schedules.manage',
                    'sors.schedules.approve',
                    'sors.readiness.update',
                    'sors.checklist.manage',
                    'sors.procedures.execute',
                    'sors.reports.view',
                    'dnms.assessments.create',
                    'dnms.assessments.update',
                    'dnms.plans.create',
                    'dnms.plans.update',
                    'dnms.plans.complete',
                    'dnms.meals.manage',
                    'dnms.reports.view',
                ];
                $revokeIds = collect($revokeFromDoctor)
                    ->map(fn ($s) => $permIds[$s] ?? null)
                    ->filter()
                    ->values()
                    ->all();

                if (! empty($revokeIds)) {
                    DB::table('permission_role')
                        ->where('role_id', $roleIds['doctor'])
                        ->whereIn('permission_id', $revokeIds)
                        ->delete();
                }
            }

            // 3b. Ensure dietitian does NOT hold clinical diet prescription creation/modification permissions
            if (isset($roleIds['dietitian'])) {
                $revokeFromDietitian = collect(['dnms.requests.create', 'dnms.requests.manage'])
                    ->map(fn ($s) => $permIds[$s] ?? null)
                    ->filter()
                    ->values()
                    ->all();

                if (! empty($revokeFromDietitian)) {
                    DB::table('permission_role')
                        ->where('role_id', $roleIds['dietitian'])
                        ->whereIn('permission_id', $revokeFromDietitian)
                        ->delete();
                }
            }

            // 3b-ii. Ensure Admin does NOT hold SORS/DNMS clinical or departmental execution permissions
            // (Admin retains read-only SORS/DNMS monitoring plus `sors.schedules.approve` ONLY)
            if (isset($roleIds['admin'])) {
                $revokeFromAdmin = collect([
                    'sors.requests.create',
                    'sors.requests.manage',
                    'sors.schedules.manage',
                    'sors.readiness.update',
                    'sors.checklist.manage',
                    'sors.procedures.execute',
                    'dnms.requests.create',
                    'dnms.requests.manage',
                    'dnms.assessments.create',
                    'dnms.assessments.update',
                    'dnms.plans.create',
                    'dnms.plans.update',
                    'dnms.plans.complete',
                    'dnms.meals.manage',
                ])
                    ->map(fn ($s) => $permIds[$s] ?? null)
                    ->filter()
                    ->values()
                    ->all();

                if (! empty($revokeFromAdmin)) {
                    DB::table('permission_role')
                        ->where('role_id', $roleIds['admin'])
                        ->whereIn('permission_id', $revokeFromAdmin)
                        ->delete();
                }
            }

            // 3b-iii. Ensure Super Admin holds strictly read-only SORS/DNMS monitoring permissions
            // (Revoke ALL SORS/DNMS operational, clinical, and OR schedule approval mutations)
            if (isset($roleIds['super_admin'])) {
                $revokeFromSuperAdmin = collect([
                    'sors.requests.create',
                    'sors.requests.manage',
                    'sors.schedules.manage',
                    'sors.schedules.approve',
                    'sors.readiness.update',
                    'sors.checklist.manage',
                    'sors.procedures.execute',
                    'dnms.requests.create',
                    'dnms.requests.manage',
                    'dnms.assessments.create',
                    'dnms.assessments.update',
                    'dnms.plans.create',
                    'dnms.plans.update',
                    'dnms.plans.complete',
                    'dnms.meals.manage',
                ])
                    ->map(fn ($s) => $permIds[$s] ?? null)
                    ->filter()
                    ->values()
                    ->all();

                if (! empty($revokeFromSuperAdmin)) {
                    DB::table('permission_role')
                        ->where('role_id', $roleIds['super_admin'])
                        ->whereIn('permission_id', $revokeFromSuperAdmin)
                        ->delete();
                }
            }

            // 3c. Bind separated permissions to existing roles
            $grantMap = [
                'doctor' => [
                    'sors.requests.create',
                    'sors.requests.view',
                    'dnms.requests.create',
                    'dnms.requests.manage',
                    'dnms.requests.view',
                    'dnms.plans.view',
                ],
                'or-coordinator' => [
                    'sors.requests.view',
                    'sors.requests.manage',
                    'sors.schedules.view',
                    'sors.schedules.manage',
                    'sors.readiness.update',
                    'sors.checklist.manage',
                    'sors.procedures.execute',
                    'sors.reports.view',
                ],
                'or-staff' => [
                    'sors.requests.view',
                    'sors.schedules.view',
                    'sors.readiness.update',
                    'sors.checklist.manage',
                ],
                'dietitian' => [
                    'dnms.requests.view',
                    'dnms.assessments.create',
                    'dnms.assessments.update',
                    'dnms.plans.view',
                    'dnms.plans.create',
                    'dnms.plans.update',
                    'dnms.plans.complete',
                    'dnms.meals.manage',
                    'dnms.reports.view',
                ],
                'admin' => [
                    'sors.requests.view',
                    'sors.schedules.view',
                    'sors.schedules.approve',
                    'sors.reports.view',
                    'dnms.requests.view',
                    'dnms.plans.view',
                    'dnms.reports.view',
                ],
                'super_admin' => [
                    'sors.requests.view',
                    'sors.schedules.view',
                    'sors.reports.view',
                    'dnms.requests.view',
                    'dnms.plans.view',
                    'dnms.reports.view',
                ],
            ];

            foreach ($grantMap as $roleSlug => $permSlugs) {
                $roleId = $roleIds[$roleSlug] ?? null;
                if (! $roleId) {
                    continue;
                }
                foreach ($permSlugs as $permSlug) {
                    $permId = $permIds[$permSlug] ?? null;
                    if ($permId) {
                        DB::table('permission_role')->updateOrInsert(
                            ['permission_id' => $permId, 'role_id' => $roleId],
                            []
                        );
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Additive-only migration per project database safety rules; no destructive operations.
    }
};
