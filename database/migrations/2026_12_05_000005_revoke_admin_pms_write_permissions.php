<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PMS write/operational permissions to revoke from the Admin role.
     * Admin retains read-only PMS monitoring permissions; Pharmacist remains untouched.
     */
    private const ADMIN_REVOKED_PMS_WRITE_PERMISSIONS = [
        'pms.products.create',
        'pms.products.edit',
        'pms.pricing.manage',
        'pms.pricing.approve',
        'pms.counts.perform',
        'pms.counts.review',
        'pms.adjustments.create',
        'pms.adjustments.approve',
        'pms.orders.create',
        'pms.orders.submit',
        'pms.orders.approve',
        'pms.orders.cancel',
        'pms.orders.fulfill',
        'pms.orders.manage',
        'pms.supply_requests.create',
        'pms.supply_requests.submit',
        'pms.receiving.record',
        'pms.receiving.confirm',
        'pms.billing.forward',
        'pms.discounts.custom_override',
        'pms.discounts.institutional',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('permission_role')) {
            return;
        }

        $adminRoleId = DB::table('roles')->where('slug', 'admin')->value('id');
        if (! $adminRoleId) {
            return;
        }

        $revokedPermissionIds = DB::table('permissions')
            ->whereIn('slug', self::ADMIN_REVOKED_PMS_WRITE_PERMISSIONS)
            ->pluck('id')
            ->all();

        if (! empty($revokedPermissionIds)) {
            DB::table('permission_role')
                ->where('role_id', $adminRoleId)
                ->whereIn('permission_id', $revokedPermissionIds)
                ->delete();
        }

        // Ensure Admin retains sors.schedules.approve idempotently
        $now = now();
        $approvePermId = DB::table('permissions')->where('slug', 'sors.schedules.approve')->value('id');
        if (! $approvePermId) {
            $approvePermId = DB::table('permissions')->insertGetId([
                'name'       => 'Approve OR Schedules',
                'slug'       => 'sors.schedules.approve',
                'module'     => 'SORS',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $exists = DB::table('permission_role')
            ->where('role_id', $adminRoleId)
            ->where('permission_id', $approvePermId)
            ->exists();

        if (! $exists) {
            DB::table('permission_role')->insert([
                'role_id'       => $adminRoleId,
                'permission_id' => $approvePermId,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('permission_role')) {
            return;
        }

        $adminRoleId = DB::table('roles')->where('slug', 'admin')->value('id');
        if (! $adminRoleId) {
            return;
        }

        $permissionIds = DB::table('permissions')
            ->whereIn('slug', self::ADMIN_REVOKED_PMS_WRITE_PERMISSIONS)
            ->pluck('id')
            ->all();

        foreach ($permissionIds as $permissionId) {
            $exists = DB::table('permission_role')
                ->where('role_id', $adminRoleId)
                ->where('permission_id', $permissionId)
                ->exists();

            if (! $exists) {
                DB::table('permission_role')->insert([
                    'role_id'       => $adminRoleId,
                    'permission_id' => $permissionId,
                ]);
            }
        }
    }
};
