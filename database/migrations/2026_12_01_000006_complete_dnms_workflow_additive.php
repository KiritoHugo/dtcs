<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Complete DNMS 5-Role Hospital Workflow (Doctor -> Dietitian -> DNMS Staff -> Admin / Super Admin).
 *
 * Strictly additive, reversible, and non-destructive:
 *  - Provisions the `dnms-staff` role using the existing custom RBAC tables (no duplicate roles).
 *  - Adds least-privilege DNMS meal preparation/dispatch/delivery & Dietitian review/activation permissions.
 *  - Adds nullable amendment & cancellation audit fields to `diet_requests`.
 *  - Expands `diet_plans.status` to include `Draft`, `Superseded`, `Discontinued` and adds activation/discontinuation fields.
 *  - Separates meal preparation status from meal delivery status on `meal_schedules` and adds dispatch/refusal/failure/issue fields.
 *  - Creates `meal_delivery_delays` table for multi-event delay reporting preserving original scheduled meal times.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Additive clinical amendment & cancellation tracking on `diet_requests`
        if (Schema::hasTable('diet_requests')) {
            Schema::table('diet_requests', function (Blueprint $table) {
                if (! Schema::hasColumn('diet_requests', 'supersedes_request_id')) {
                    $table->unsignedBigInteger('supersedes_request_id')->nullable()->after('patient_admission_id');
                    $table->index('supersedes_request_id', 'diet_requests_supersedes_idx');
                }
                if (! Schema::hasColumn('diet_requests', 'amendment_reason')) {
                    $table->text('amendment_reason')->nullable()->after('supersedes_request_id');
                }
                if (! Schema::hasColumn('diet_requests', 'cancellation_reason')) {
                    $table->text('cancellation_reason')->nullable()->after('discontinued_at');
                }
                if (! Schema::hasColumn('diet_requests', 'cancelled_by')) {
                    $table->unsignedBigInteger('cancelled_by')->nullable()->after('cancellation_reason');
                }
                if (! Schema::hasColumn('diet_requests', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
                }
                if (! Schema::hasColumn('diet_requests', 'cancellation_review_required')) {
                    $table->boolean('cancellation_review_required')->default(false)->after('cancelled_at');
                }
            });
        }

        // 2. Additive lifecycle statuses & activation/discontinuation columns on `diet_plans`
        if (Schema::hasTable('diet_plans')) {
            $driver = DB::getDriverName();
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement("ALTER TABLE diet_plans MODIFY COLUMN status ENUM('Draft','Active','Revised','Completed','Superseded','Discontinued') NOT NULL DEFAULT 'Active'");
            }

            Schema::table('diet_plans', function (Blueprint $table) {
                if (! Schema::hasColumn('diet_plans', 'portion_guidelines')) {
                    $table->text('portion_guidelines')->nullable()->after('plan_details');
                }
                if (! Schema::hasColumn('diet_plans', 'preparation_instructions')) {
                    $table->text('preparation_instructions')->nullable()->after('portion_guidelines');
                }
                if (! Schema::hasColumn('diet_plans', 'review_date')) {
                    $table->date('review_date')->nullable()->after('end_date');
                }
                if (! Schema::hasColumn('diet_plans', 'activated_by')) {
                    $table->unsignedBigInteger('activated_by')->nullable()->after('updated_by');
                }
                if (! Schema::hasColumn('diet_plans', 'activated_at')) {
                    $table->timestamp('activated_at')->nullable()->after('activated_by');
                }
                if (! Schema::hasColumn('diet_plans', 'discontinued_reason')) {
                    $table->text('discontinued_reason')->nullable()->after('completed_at');
                }
                if (! Schema::hasColumn('diet_plans', 'discontinued_by')) {
                    $table->unsignedBigInteger('discontinued_by')->nullable()->after('discontinued_reason');
                }
                if (! Schema::hasColumn('diet_plans', 'discontinued_at')) {
                    $table->timestamp('discontinued_at')->nullable()->after('discontinued_by');
                }
                if (! Schema::hasColumn('diet_plans', 'supersedes_plan_id')) {
                    $table->unsignedBigInteger('supersedes_plan_id')->nullable()->after('discontinued_at');
                    $table->index('supersedes_plan_id', 'diet_plans_supersedes_idx');
                }
            });
        }

        // 3. Separate Meal Preparation Status & Meal Delivery Status + Dispatch/Refusal/Failure/Issues on `meal_schedules`
        if (Schema::hasTable('meal_schedules')) {
            Schema::table('meal_schedules', function (Blueprint $table) {
                if (! Schema::hasColumn('meal_schedules', 'scheduled_time')) {
                    $table->string('scheduled_time', 16)->nullable()->after('meal_date');
                }
                if (! Schema::hasColumn('meal_schedules', 'portion_size')) {
                    $table->string('portion_size', 150)->nullable()->after('menu');
                }
                if (! Schema::hasColumn('meal_schedules', 'preparation_instructions')) {
                    $table->text('preparation_instructions')->nullable()->after('portion_size');
                }
                if (! Schema::hasColumn('meal_schedules', 'preparation_status')) {
                    $table->string('preparation_status', 32)->default('Not Started')->after('is_served');
                    $table->index('preparation_status', 'meal_schedules_prep_status_idx');
                }
                if (! Schema::hasColumn('meal_schedules', 'preparation_started_at')) {
                    $table->timestamp('preparation_started_at')->nullable()->after('preparation_status');
                }
                if (! Schema::hasColumn('meal_schedules', 'preparation_ready_at')) {
                    $table->timestamp('preparation_ready_at')->nullable()->after('preparation_started_at');
                }
                if (! Schema::hasColumn('meal_schedules', 'preparation_issue')) {
                    $table->text('preparation_issue')->nullable()->after('preparation_ready_at');
                }
                if (! Schema::hasColumn('meal_schedules', 'preparation_issue_by')) {
                    $table->unsignedBigInteger('preparation_issue_by')->nullable()->after('preparation_issue');
                }
                if (! Schema::hasColumn('meal_schedules', 'preparation_issue_at')) {
                    $table->timestamp('preparation_issue_at')->nullable()->after('preparation_issue_by');
                }
                if (! Schema::hasColumn('meal_schedules', 'dispatched_by')) {
                    $table->unsignedBigInteger('dispatched_by')->nullable()->after('prepared_by');
                }
                if (! Schema::hasColumn('meal_schedules', 'dispatched_at')) {
                    $table->timestamp('dispatched_at')->nullable()->after('dispatched_by');
                }
                if (! Schema::hasColumn('meal_schedules', 'delivery_destination')) {
                    $table->string('delivery_destination', 180)->nullable()->after('dispatched_at');
                }
                if (! Schema::hasColumn('meal_schedules', 'recipient_name')) {
                    $table->string('recipient_name', 150)->nullable()->after('delivered_at');
                }
                if (! Schema::hasColumn('meal_schedules', 'refusal_reason')) {
                    $table->text('refusal_reason')->nullable()->after('delivery_notes');
                }
                if (! Schema::hasColumn('meal_schedules', 'refused_at')) {
                    $table->timestamp('refused_at')->nullable()->after('refusal_reason');
                }
                if (! Schema::hasColumn('meal_schedules', 'failure_reason')) {
                    $table->text('failure_reason')->nullable()->after('refused_at');
                }
                if (! Schema::hasColumn('meal_schedules', 'failed_at')) {
                    $table->timestamp('failed_at')->nullable()->after('failure_reason');
                }
            });

            // Backfill preparation_status safely from existing delivery_status / is_served values
            DB::table('meal_schedules')
                ->where('preparation_status', 'Not Started')
                ->where(function ($q) {
                    $q->where('is_served', true)
                        ->orWhereIn('delivery_status', ['Ready for Delivery', 'Dispatched', 'Delivered', 'Refused', 'Delivery Failed']);
                })
                ->update(['preparation_status' => 'Ready']);

            DB::table('meal_schedules')
                ->where('preparation_status', 'Not Started')
                ->where('delivery_status', 'Preparing')
                ->update(['preparation_status' => 'Preparing']);
        }

        // 4. Separate Meal Delivery Delays history table (preserves original scheduled time; supports multiple events)
        if (! Schema::hasTable('meal_delivery_delays')) {
            Schema::create('meal_delivery_delays', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('meal_schedule_id');
                $table->unsignedBigInteger('reported_by');
                $table->text('delay_reason');
                $table->timestamp('original_scheduled_at')->nullable();
                $table->timestamp('expected_delivery_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('reported_at')->useCurrent();
                $table->timestamps();

                $table->index('meal_schedule_id', 'meal_delays_schedule_idx');
                $table->index('reported_by', 'meal_delays_reporter_idx');
                $table->foreign('meal_schedule_id')->references('id')->on('meal_schedules')->onDelete('cascade');
                $table->foreign('reported_by')->references('id')->on('users')->onDelete('restrict');
            });
        }

        // 5. Provision `dnms-staff` role and least-privilege DNMS permissions using existing custom RBAC
        if (Schema::hasTable('roles')) {
            $now = now();
            if (! DB::table('roles')->where('slug', 'dnms-staff')->exists()) {
                DB::table('roles')->insert([
                    'name'            => 'DNMS Staff',
                    'slug'            => 'dnms-staff',
                    'description'     => 'Dietary and Nutrition Management staff responsible for meal preparation, dispatch, delivery confirmation, and operational issue reporting.',
                    'dashboard_route' => 'diet.meals.index',
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
            }
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role') && Schema::hasTable('roles')) {
            $now = now();
            $permissions = [
                ['slug' => 'dnms.requests.review',      'name' => 'Review Clinical Diet Requests',       'module' => 'DNMS'],
                ['slug' => 'dnms.plans.activate',       'name' => 'Activate Therapeutic Diet Plans',     'module' => 'DNMS'],
                ['slug' => 'dnms.plans.discontinue',    'name' => 'Discontinue Therapeutic Diet Plans',  'module' => 'DNMS'],
                ['slug' => 'dnms.meals.view',           'name' => 'View Meal Preparation Queue',         'module' => 'DNMS'],
                ['slug' => 'dnms.meals.prepare',        'name' => 'Record Meal Preparation Progress',    'module' => 'DNMS'],
                ['slug' => 'dnms.meals.dispatch',       'name' => 'Dispatch Prepared Meals',             'module' => 'DNMS'],
                ['slug' => 'dnms.meals.deliver',        'name' => 'Confirm Meal Delivery Outcomes',      'module' => 'DNMS'],
                ['slug' => 'dnms.meals.issues.report',  'name' => 'Report Meal Prep & Delivery Issues',  'module' => 'DNMS'],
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

            $roleIds = DB::table('roles')
                ->whereIn('slug', ['doctor', 'dietitian', 'dnms-staff', 'admin', 'super_admin'])
                ->pluck('id', 'slug');

            $permIds = DB::table('permissions')
                ->where('module', 'DNMS')
                ->pluck('id', 'slug');

            $grants = [
                'dietitian' => [
                    'dnms.requests.review',
                    'dnms.plans.activate',
                    'dnms.plans.discontinue',
                    'dnms.meals.view',
                ],
                'dnms-staff' => [
                    'dnms.plans.view',
                    'dnms.meals.view',
                    'dnms.meals.prepare',
                    'dnms.meals.dispatch',
                    'dnms.meals.deliver',
                    'dnms.meals.issues.report',
                ],
                'admin' => [
                    'dnms.meals.view',
                ],
            ];

            foreach ($grants as $roleSlug => $permSlugs) {
                $roleId = $roleIds[$roleSlug] ?? null;
                if (! $roleId) {
                    continue;
                }
                foreach ($permSlugs as $slug) {
                    $permId = $permIds[$slug] ?? null;
                    if ($permId) {
                        DB::table('permission_role')->updateOrInsert(
                            ['permission_id' => $permId, 'role_id' => $roleId],
                            []
                        );
                    }
                }
            }

            // Ensure DNMS Staff holds ZERO clinical diet-order or Dietitian review/plan-mutation permissions
            if (isset($roleIds['dnms-staff'])) {
                $forbiddenForDnmsStaff = [
                    'dnms.requests.create',
                    'dnms.requests.manage',
                    'dnms.requests.review',
                    'dnms.assessments.create',
                    'dnms.assessments.update',
                    'dnms.plans.create',
                    'dnms.plans.update',
                    'dnms.plans.activate',
                    'dnms.plans.complete',
                    'dnms.plans.discontinue',
                ];
                $revokeIds = collect($forbiddenForDnmsStaff)
                    ->map(fn ($s) => $permIds[$s] ?? null)
                    ->filter()
                    ->values()
                    ->all();

                if (! empty($revokeIds)) {
                    DB::table('permission_role')
                        ->where('role_id', $roleIds['dnms-staff'])
                        ->whereIn('permission_id', $revokeIds)
                        ->delete();
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('meal_delivery_delays')) {
            Schema::dropIfExists('meal_delivery_delays');
        }

        if (Schema::hasTable('meal_schedules')) {
            Schema::table('meal_schedules', function (Blueprint $table) {
                foreach ([
                    'scheduled_time',
                    'portion_size',
                    'preparation_instructions',
                    'preparation_status',
                    'preparation_started_at',
                    'preparation_ready_at',
                    'preparation_issue',
                    'preparation_issue_by',
                    'preparation_issue_at',
                    'dispatched_by',
                    'dispatched_at',
                    'delivery_destination',
                    'recipient_name',
                    'refusal_reason',
                    'refused_at',
                    'failure_reason',
                    'failed_at',
                ] as $col) {
                    if (Schema::hasColumn('meal_schedules', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('diet_plans')) {
            Schema::table('diet_plans', function (Blueprint $table) {
                foreach ([
                    'portion_guidelines',
                    'preparation_instructions',
                    'review_date',
                    'activated_by',
                    'activated_at',
                    'discontinued_reason',
                    'discontinued_by',
                    'discontinued_at',
                    'supersedes_plan_id',
                ] as $col) {
                    if (Schema::hasColumn('diet_plans', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('diet_requests')) {
            Schema::table('diet_requests', function (Blueprint $table) {
                foreach ([
                    'supersedes_request_id',
                    'amendment_reason',
                    'cancellation_reason',
                    'cancelled_by',
                    'cancelled_at',
                    'cancellation_review_required',
                ] as $col) {
                    if (Schema::hasColumn('diet_requests', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
