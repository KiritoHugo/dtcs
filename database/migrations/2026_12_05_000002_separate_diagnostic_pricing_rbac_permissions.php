<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // 1. Ensure LIS & RIS catalog and pricing permissions exist (reuse existing slugs; zero PMS changes)
        $permissions = [
            ['slug' => 'lis.catalog.view',           'name' => 'View Lab Test Catalog & Ranges',        'module' => 'Laboratory'],
            ['slug' => 'lis.catalog.manage',         'name' => 'Manage Lab Test Catalog Configuration', 'module' => 'Laboratory'],
            ['slug' => 'lis.pricing.view',           'name' => 'View Laboratory Service Pricing',       'module' => 'Laboratory'],
            ['slug' => 'lis.pricing.manage',         'name' => 'Manage Laboratory Service Pricing',     'module' => 'Laboratory'],
            ['slug' => 'lis.pricing.history.view',   'name' => 'View Laboratory Pricing History',       'module' => 'Laboratory'],
            ['slug' => 'lis.pricing.change_request', 'name' => 'Submit Laboratory Price Change Requests','module' => 'Laboratory'],

            ['slug' => 'ris.catalog.view',           'name' => 'View Radiology Procedure Catalog',      'module' => 'Radiology'],
            ['slug' => 'ris.catalog.manage',         'name' => 'Manage Radiology Procedure Catalog',    'module' => 'Radiology'],
            ['slug' => 'ris.pricing.view',           'name' => 'View Radiology Service Pricing',        'module' => 'Radiology'],
            ['slug' => 'ris.pricing.manage',         'name' => 'Manage Radiology Service Pricing',      'module' => 'Radiology'],
            ['slug' => 'ris.pricing.history.view',   'name' => 'View Radiology Pricing History',        'module' => 'Radiology'],
            ['slug' => 'ris.pricing.change_request', 'name' => 'Submit Radiology Price Change Requests','module' => 'Radiology'],
        ];

        $permIds = [];
        foreach ($permissions as $perm) {
            $existing = DB::table('permissions')->where('slug', $perm['slug'])->first();
            if ($existing) {
                $permIds[$perm['slug']] = $existing->id;
            } else {
                $permIds[$perm['slug']] = DB::table('permissions')->insertGetId([
                    'name'       => $perm['name'],
                    'slug'       => $perm['slug'],
                    'module'     => $perm['module'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Helper to attach permissions idempotently without disturbing existing role assignments
        $attach = function (string $roleSlug, array $slugs) use ($permIds): void {
            $role = DB::table('roles')->where('slug', $roleSlug)->first();
            if (! $role) {
                return;
            }
            foreach ($slugs as $slug) {
                $pid = $permIds[$slug] ?? DB::table('permissions')->where('slug', $slug)->value('id');
                if (! $pid) {
                    continue;
                }
                $exists = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $pid)
                    ->exists();
                if (! $exists) {
                    DB::table('permission_role')->insert([
                        'role_id'       => $role->id,
                        'permission_id' => $pid,
                    ]);
                }
            }
        };

        // 2. Admin: official operational owner of LIS & RIS catalog and service pricing
        $attach('admin', [
            'lis.catalog.view',
            'lis.catalog.manage',
            'lis.pricing.view',
            'lis.pricing.manage',
            'lis.pricing.history.view',
            'ris.catalog.view',
            'ris.catalog.manage',
            'ris.pricing.view',
            'ris.pricing.manage',
            'ris.pricing.history.view',
        ]);

        // 3. Doctor: read-only pricing visibility when ordering LIS & RIS services
        $attach('doctor', [
            'lis.catalog.view',
            'lis.pricing.view',
            'ris.catalog.view',
            'ris.pricing.view',
        ]);

        // 4. Clinical staff: read-only pricing visibility within their respective clinical modules
        $attach('med-tech', ['lis.pricing.view']);
        $attach('radiology', ['ris.pricing.view']);
        $attach('rad-tech', ['ris.pricing.view']);
        $attach('radiologist', ['ris.pricing.view']);

        // 5. Super Admin: revoke operational LIS/RIS catalog & pricing write permissions ONLY
        //    (Keep technical administration & PMS permissions completely unchanged!)
        $superAdminRole = DB::table('roles')->where('slug', 'super_admin')->first();
        if ($superAdminRole) {
            $revokeSlugs = [
                'catalog.master.manage',
                'lis.catalog.manage',
                'lis.pricing.manage',
                'ris.catalog.manage',
                'ris.pricing.manage',
            ];
            $revokeIds = DB::table('permissions')
                ->whereIn('slug', $revokeSlugs)
                ->pluck('id')
                ->all();

            if (! empty($revokeIds)) {
                DB::table('permission_role')
                    ->where('role_id', $superAdminRole->id)
                    ->whereIn('permission_id', $revokeIds)
                    ->delete();
            }
        }
    }

    public function down(): void
    {
        // Non-destructive: do not delete permissions or corrupt role assignments on rollback.
    }
};
