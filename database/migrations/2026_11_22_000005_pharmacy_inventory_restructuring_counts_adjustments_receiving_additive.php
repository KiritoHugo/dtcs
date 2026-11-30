<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Inventory Counts & Count Items (`pharmacy_inventory_counts`, `pharmacy_inventory_count_items`)
        if (! Schema::hasTable('pharmacy_inventory_counts')) {
            Schema::create('pharmacy_inventory_counts', function (Blueprint $table) {
                $table->id();
                $table->string('count_no', 64)->unique();
                $table->string('title', 180);
                $table->string('category_scope', 100)->nullable()->index();
                $table->date('count_date')->index();
                $table->string('status', 40)->default('Draft')->index(); // Draft, In Progress, Submitted, Under Review, Approved, Completed
                $table->unsignedBigInteger('counted_by')->index();
                $table->timestamp('counted_at')->nullable();
                $table->unsignedBigInteger('submitted_by')->nullable()->index();
                $table->timestamp('submitted_at')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable()->index();
                $table->timestamp('reviewed_at')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable()->index();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->text('remarks')->nullable();
                $table->text('review_notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('pharmacy_inventory_count_items')) {
            Schema::create('pharmacy_inventory_count_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pharmacy_inventory_count_id');
                $table->unsignedBigInteger('pharmacy_product_id')->nullable();
                $table->string('medicine_code', 64)->nullable();
                $table->string('medication_name', 255);
                $table->string('lot_number', 100)->nullable();
                $table->string('unit', 50)->default('unit');
                $table->integer('system_quantity')->default(0);
                $table->integer('physical_quantity')->nullable();
                $table->integer('variance')->nullable(); // physical_quantity - system_quantity
                $table->unsignedBigInteger('pharmacy_stock_adjustment_id')->nullable();
                $table->string('remarks', 500)->nullable();
                $table->timestamps();

                $table->index('pharmacy_inventory_count_id', 'pms_cnt_items_cnt_id_idx');
                $table->index('pharmacy_product_id', 'pms_cnt_items_prod_id_idx');
                $table->index('medicine_code', 'pms_cnt_items_med_code_idx');
                $table->index('pharmacy_stock_adjustment_id', 'pms_cnt_items_adj_id_idx');
            });
        }

        // 2. Additive Approval & Link Columns on `pharmacy_stock_adjustments`
        if (Schema::hasTable('pharmacy_stock_adjustments')) {
            Schema::table('pharmacy_stock_adjustments', function (Blueprint $table) {
                if (! Schema::hasColumn('pharmacy_stock_adjustments', 'pharmacy_product_id')) {
                    $table->unsignedBigInteger('pharmacy_product_id')->nullable()->after('adjustment_no')->index();
                }
                if (! Schema::hasColumn('pharmacy_stock_adjustments', 'inventory_batch_id')) {
                    $table->unsignedBigInteger('inventory_batch_id')->nullable()->after('pharmacy_product_id')->index();
                }
                if (! Schema::hasColumn('pharmacy_stock_adjustments', 'status')) {
                    $table->string('status', 40)->default('Completed')->after('reason')->index();
                }
                if (! Schema::hasColumn('pharmacy_stock_adjustments', 'supporting_document_ref')) {
                    $table->string('supporting_document_ref', 180)->nullable()->after('status');
                }
                if (! Schema::hasColumn('pharmacy_stock_adjustments', 'inventory_count_id')) {
                    $table->unsignedBigInteger('inventory_count_id')->nullable()->after('supporting_document_ref')->index();
                }
                if (! Schema::hasColumn('pharmacy_stock_adjustments', 'reviewed_by')) {
                    $table->unsignedBigInteger('reviewed_by')->nullable()->after('adjusted_at')->index();
                }
                if (! Schema::hasColumn('pharmacy_stock_adjustments', 'reviewed_at')) {
                    $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
                }
                if (! Schema::hasColumn('pharmacy_stock_adjustments', 'approved_by')) {
                    $table->unsignedBigInteger('approved_by')->nullable()->after('reviewed_at')->index();
                }
                if (! Schema::hasColumn('pharmacy_stock_adjustments', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->after('approved_by');
                }
                if (! Schema::hasColumn('pharmacy_stock_adjustments', 'rejection_reason')) {
                    $table->text('rejection_reason')->nullable()->after('approved_at');
                }
            });
        }

        // 3. Additive Supply Request Fields on `pharmacy_order_requests`
        if (Schema::hasTable('pharmacy_order_requests')) {
            Schema::table('pharmacy_order_requests', function (Blueprint $table) {
                if (! Schema::hasColumn('pharmacy_order_requests', 'priority')) {
                    $table->string('priority', 32)->default('Normal')->after('destination_subsystem')->index();
                }
                if (! Schema::hasColumn('pharmacy_order_requests', 'remarks')) {
                    $table->text('remarks')->nullable()->after('reason');
                }
                if (! Schema::hasColumn('pharmacy_order_requests', 'cancelled_by')) {
                    $table->unsignedBigInteger('cancelled_by')->nullable()->after('cancelled_at')->index();
                }
            });
        }

        // 4. Supply Delivery Receiving Tables (`pharmacy_supply_receivings`, `pharmacy_supply_receiving_items`)
        if (! Schema::hasTable('pharmacy_supply_receivings')) {
            Schema::create('pharmacy_supply_receivings', function (Blueprint $table) {
                $table->id();
                $table->string('receiving_no', 64)->unique();
                $table->unsignedBigInteger('pharmacy_order_request_id')->index();
                $table->string('supplying_department', 150)->index();
                $table->string('delivery_reference', 128)->index();
                $table->date('received_date')->index();
                $table->unsignedBigInteger('received_by')->index();
                $table->unsignedBigInteger('confirmed_by')->nullable()->index();
                $table->timestamp('confirmed_at')->nullable();
                // Pending Receipt, Receiving in Progress, Partially Received, Fully Received, Completed with Discrepancy
                $table->string('status', 64)->default('Pending Receipt')->index();
                $table->string('idempotency_key', 128)->nullable()->unique();
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('pharmacy_supply_receiving_items')) {
            Schema::create('pharmacy_supply_receiving_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pharmacy_supply_receiving_id');
                $table->unsignedBigInteger('pharmacy_order_request_item_id')->nullable();
                $table->unsignedBigInteger('pharmacy_product_id')->nullable();
                $table->string('medicine_code', 64)->nullable();
                $table->string('medication_name', 255);
                $table->string('unit', 50)->default('unit');
                $table->integer('requested_quantity')->default(0);
                $table->integer('delivered_quantity')->default(0);
                $table->integer('accepted_quantity')->default(0);
                $table->integer('rejected_quantity')->default(0);
                $table->string('lot_number', 100)->nullable();
                $table->date('expiry_date')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->unsignedBigInteger('inventory_batch_id')->nullable();
                $table->timestamps();

                $table->index('pharmacy_supply_receiving_id', 'pms_rcv_items_rcv_id_idx');
                $table->index('pharmacy_order_request_item_id', 'pms_rcv_items_req_item_idx');
                $table->index('pharmacy_product_id', 'pms_rcv_items_prod_id_idx');
                $table->index('inventory_batch_id', 'pms_rcv_items_batch_id_idx');
            });
        }

        // 5. Seed Granular RBAC Permissions for Restructured Pharmacy Inventory Module (DTCS native RBAC)
        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role') && Schema::hasTable('roles')) {
            $now = now();
            $permissions = [
                // Products & Pricing
                ['slug' => 'pms.products.view',            'name' => 'View Product Catalog',                   'module' => 'Pharmacy'],
                ['slug' => 'pms.products.create',          'name' => 'Add New Medicine to Product Catalog',    'module' => 'Pharmacy'],
                ['slug' => 'pms.products.edit',            'name' => 'Edit Pharmacy Product Details',          'module' => 'Pharmacy'],
                ['slug' => 'pms.pricing.manage',           'name' => 'Manage Product Pricing',                 'module' => 'Pharmacy'],
                ['slug' => 'pms.pricing.history',          'name' => 'View Product Price History',             'module' => 'Pharmacy'],
                // Stock Management
                ['slug' => 'pms.stock.view',               'name' => 'View Stock Monitoring & Movements',      'module' => 'Pharmacy'],
                ['slug' => 'pms.counts.perform',           'name' => 'Perform Physical Inventory Counts',      'module' => 'Pharmacy'],
                ['slug' => 'pms.counts.review',            'name' => 'Review & Approve Inventory Counts',      'module' => 'Pharmacy'],
                ['slug' => 'pms.adjustments.create',       'name' => 'Create Stock Adjustment Requests',       'module' => 'Pharmacy'],
                ['slug' => 'pms.adjustments.approve',      'name' => 'Approve or Reject Stock Adjustments',    'module' => 'Pharmacy'],
                // Supply Requests & Receiving
                ['slug' => 'pms.supply_requests.create',   'name' => 'Create Internal Supply Requests',        'module' => 'Pharmacy'],
                ['slug' => 'pms.supply_requests.submit',   'name' => 'Submit Internal Supply Requests',        'module' => 'Pharmacy'],
                ['slug' => 'pms.supply_requests.track',    'name' => 'Track Internal Supply Requests',         'module' => 'Pharmacy'],
                ['slug' => 'pms.receiving.record',         'name' => 'Record Supply Deliveries',               'module' => 'Pharmacy'],
                ['slug' => 'pms.receiving.confirm',        'name' => 'Confirm Supply Delivery Receipt',        'module' => 'Pharmacy'],
            ];

            foreach ($permissions as $perm) {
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

            $pharmacistPerms = [
                'pms.products.view',
                'pms.products.create',
                'pms.products.edit',
                'pms.pricing.manage',
                'pms.pricing.history',
                'pms.stock.view',
                'pms.counts.perform',
                'pms.adjustments.create',
                'pms.supply_requests.create',
                'pms.supply_requests.submit',
                'pms.supply_requests.track',
                'pms.receiving.record',
                'pms.receiving.confirm',
            ];

            $supervisorPerms = array_merge($pharmacistPerms, [
                'pms.counts.review',
                'pms.adjustments.approve',
            ]);

            $roleMap = [
                'pharmacist'  => $pharmacistPerms,
                'admin'       => $supervisorPerms,
                'super_admin' => $supervisorPerms,
            ];

            $roleIds = DB::table('roles')->whereIn('slug', array_keys($roleMap))->pluck('id', 'slug');
            $permIds = DB::table('permissions')->whereIn('slug', array_column($permissions, 'slug'))->pluck('id', 'slug');

            foreach ($roleMap as $roleSlug => $permSlugs) {
                $roleId = $roleIds[$roleSlug] ?? null;
                if (! $roleId) {
                    continue;
                }
                foreach ($permSlugs as $permSlug) {
                    $permId = $permIds[$permSlug] ?? null;
                    if (! $permId) {
                        continue;
                    }
                    DB::table('permission_role')->updateOrInsert(
                        ['permission_id' => $permId, 'role_id' => $roleId],
                        []
                    );
                }
            }
        }
    }

    public function down(): void
    {
        // Strictly additive migration per DTCS database safety rules.
    }
};
