<?php

namespace App\Http\Controllers\Diet;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DietPlan;
use App\Models\DietRequest;
use App\Models\MealDeliveryDelay;
use App\Models\MealSchedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Strictly READ-ONLY DNMS Operational & Lifecycle Monitoring Controller
 * for Admin (operational oversight) and Super Admin (system oversight, read-only).
 * Exposes zero clinical or operational mutation routes.
 */
class DnmsMonitoringController extends Controller
{
    public const VALID_TABS = [
        'requests',
        'plans',
        'meals',
        'exceptions',
        'cancellations',
        'audit',
    ];

    public function index(Request $request): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(['super_admin', 'admin'])) {
            abort(403, 'Unauthorized. DNMS Monitoring is restricted to Admin and Super Admin.');
        }

        $activeTab = (string) $request->input('tab', 'requests');
        if (! in_array($activeTab, self::VALID_TABS, true)) {
            $activeTab = 'requests';
        }

        $search         = trim((string) $request->input('search', ''));
        $dateFrom       = $request->input('date_from');
        $dateTo         = $request->input('date_to');
        $ward           = trim((string) $request->input('ward', ''));
        $dietType       = $request->input('diet_type');
        $requestStatus  = $request->input('request_status');
        $prepStatus     = $request->input('prep_status');
        $deliveryStatus = $request->input('delivery_status');
        $dietitianId    = $request->input('dietitian_id');
        $staffId        = $request->input('dnms_staff_id');

        $hasDelaysTable = Schema::hasTable('meal_delivery_delays');

        $hasNpoCol = Schema::hasColumn('diet_requests', 'is_npo');

        // Live database operational & monitoring statistics (never hardcoded)
        $stats = [
            'total_requests'         => DietRequest::count(),
            'pending_review'         => DietRequest::where('status', 'Pending')->count(),
            'accepted_requests'      => DietRequest::where('status', 'Accepted')->count(),
            'returned_requests'      => DietRequest::where('status', 'Returned for Clarification')->count(),
            'rejected_requests'      => DietRequest::where('status', 'Rejected')->count(),
            'cancelled_requests'     => DietRequest::where('status', 'Cancelled')->count(),
            'discontinued_requests'  => DietRequest::where('status', 'Discontinued')->count(),
            'active_npo_orders'      => DietRequest::whereIn('status', ['Pending', 'Accepted', 'Active'])
                ->where(function ($q) use ($hasNpoCol) {
                    if ($hasNpoCol) {
                        $q->where('is_npo', true)->orWhere('diet_type', DietRequest::NPO_DIET_TYPE)->orWhere('diet_type', 'NPO');
                    } else {
                        $q->where('diet_type', DietRequest::NPO_DIET_TYPE)->orWhere('diet_type', 'NPO');
                    }
                })->count(),
            'active_plans'           => DietPlan::whereIn('status', ['Active', 'Revised'])->count(),
            'draft_plans'            => DietPlan::where('status', 'Draft')->count(),
            'discontinued_plans'     => DietPlan::whereIn('status', ['Discontinued', 'Superseded'])->count(),
            'meals_scheduled'        => MealSchedule::where('is_served', false)
                ->where(fn ($q) => $q->whereNull('delivery_status')->orWhereNotIn('delivery_status', ['Delivered', 'Refused', 'Delivery Failed', 'Held (NPO)']))
                ->count(),
            'meals_held_npo'         => MealSchedule::where('delivery_status', 'Held (NPO)')->count(),
            'meals_not_started'      => MealSchedule::where('preparation_status', 'Not Started')->where('is_served', false)->count(),
            'meals_preparing'        => MealSchedule::where('preparation_status', 'Preparing')->where('is_served', false)->count(),
            'meals_ready'            => MealSchedule::where('preparation_status', 'Ready')
                ->where(fn ($q) => $q->whereNull('delivery_status')->orWhereIn('delivery_status', ['Not Dispatched', 'Pending', 'Ready for Delivery']))
                ->where('is_served', false)->count(),
            'meals_dispatched'       => MealSchedule::where('delivery_status', 'Dispatched')->count(),
            'meals_delivered'        => MealSchedule::where(fn ($q) => $q->where('delivery_status', 'Delivered')->orWhere('is_served', true))->count(),
            'meals_refused'          => MealSchedule::where('delivery_status', 'Refused')->count(),
            'meals_failed'           => MealSchedule::where('delivery_status', 'Delivery Failed')->count(),
            'meals_delayed'          => $hasDelaysTable ? MealDeliveryDelay::count() : 0,
        ];

        $tabCounts = [
            'requests'      => $stats['total_requests'],
            'plans'         => DietPlan::count(),
            'meals'         => MealSchedule::count(),
            'exceptions'    => $stats['meals_refused'] + $stats['meals_failed'] + $stats['meals_delayed'],
            'cancellations' => $stats['cancelled_requests'] + $stats['discontinued_requests'] + $stats['discontinued_plans'],
            'audit'         => ActivityLog::where('module', 'Diet & Nutrition')->count(),
        ];

        $records = null;
        $delayEvents = collect();

        switch ($activeTab) {
            case 'requests':
                $query = DietRequest::with(['patient', 'doctor', 'reviewedBy', 'dietPlan', 'supersedesRequest']);
                if ($search !== '') {
                    $query->where(function ($q) use ($search) {
                        $q->where('request_no', 'like', "%{$search}%")
                            ->orWhere('diet_type', 'like', "%{$search}%")
                            ->orWhere('clinical_indication', 'like', "%{$search}%")
                            ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('patient_no', 'like', "%{$search}%"));
                    });
                }
                if ($dietType) {
                    $query->where('diet_type', $dietType);
                }
                if ($requestStatus) {
                    $query->where('status', $requestStatus);
                }
                if ($ward !== '') {
                    $query->where('ward_room_bed', 'like', "%{$ward}%");
                }
                if ($dietitianId) {
                    $query->where(fn ($q) => $q->where('reviewed_by', $dietitianId)
                        ->orWhereHas('dietPlan', fn ($pq) => $pq->where('dietitian_id', $dietitianId)));
                }
                if ($dateFrom) {
                    $query->whereDate('requested_at', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $query->whereDate('requested_at', '<=', $dateTo);
                }
                $records = $query->latest('requested_at')->paginate(15)->withQueryString();
                break;

            case 'plans':
                $query = DietPlan::with(['dietRequest.patient', 'dietRequest.doctor', 'dietitian', 'activatedBy', 'discontinuedBy'])
                    ->withCount('mealSchedules');
                if ($search !== '') {
                    $query->where(function ($q) use ($search) {
                        $q->where('plan_details', 'like', "%{$search}%")
                            ->orWhereHas('dietRequest', fn ($r) => $r->where('request_no', 'like', "%{$search}%")
                                ->orWhereHas('patient', fn ($p) => $p->where('last_name', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%")));
                    });
                }
                if ($dietType) {
                    $query->whereHas('dietRequest', fn ($r) => $r->where('diet_type', $dietType));
                }
                if ($ward !== '') {
                    $query->whereHas('dietRequest', fn ($r) => $r->where('ward_room_bed', 'like', "%{$ward}%"));
                }
                if ($dietitianId) {
                    $query->where('dietitian_id', $dietitianId);
                }
                if ($dateFrom) {
                    $query->whereDate('start_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $query->whereDate('start_date', '<=', $dateTo);
                }
                $records = $query->latest()->paginate(15)->withQueryString();
                break;

            case 'meals':
                $query = MealSchedule::with(['dietPlan.dietRequest.patient', 'dietPlan.dietitian', 'preparedBy', 'dispatchedBy', 'deliveredBy', 'delays']);
                if ($search !== '') {
                    $query->where(function ($q) use ($search) {
                        $q->where('menu', 'like', "%{$search}%")
                            ->orWhereHas('dietPlan.dietRequest', fn ($r) => $r->where('request_no', 'like', "%{$search}%")
                                ->orWhereHas('patient', fn ($p) => $p->where('last_name', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%")));
                    });
                }
                if ($dietType) {
                    $query->whereHas('dietPlan.dietRequest', fn ($r) => $r->where('diet_type', $dietType));
                }
                if ($ward !== '') {
                    $query->whereHas('dietPlan.dietRequest', fn ($r) => $r->where('ward_room_bed', 'like', "%{$ward}%"));
                }
                if ($prepStatus) {
                    $query->where('preparation_status', $prepStatus);
                }
                if ($deliveryStatus) {
                    $query->where('delivery_status', $deliveryStatus);
                }
                if ($staffId) {
                    $query->where(fn ($q) => $q->where('prepared_by', $staffId)
                        ->orWhere('dispatched_by', $staffId)
                        ->orWhere('delivered_by', $staffId));
                }
                if ($dateFrom) {
                    $query->whereDate('meal_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $query->whereDate('meal_date', '<=', $dateTo);
                }
                $records = $query->orderByDesc('meal_date')->orderByDesc('id')->paginate(15)->withQueryString();
                break;

            case 'exceptions':
                $query = MealSchedule::with(['dietPlan.dietRequest.patient', 'preparedBy', 'dispatchedBy', 'deliveredBy', 'delays.reportedBy'])
                    ->where(function ($q) use ($hasDelaysTable) {
                        $q->whereIn('delivery_status', ['Refused', 'Delivery Failed'])
                            ->orWhereNotNull('preparation_issue');
                        if ($hasDelaysTable) {
                            $q->orWhereHas('delays');
                        }
                    });
                if ($ward !== '') {
                    $query->whereHas('dietPlan.dietRequest', fn ($r) => $r->where('ward_room_bed', 'like', "%{$ward}%"));
                }
                if ($staffId) {
                    $query->where(fn ($q) => $q->where('prepared_by', $staffId)
                        ->orWhere('dispatched_by', $staffId)
                        ->orWhere('delivered_by', $staffId));
                }
                if ($dateFrom) {
                    $query->whereDate('meal_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $query->whereDate('meal_date', '<=', $dateTo);
                }
                $records = $query->orderByDesc('meal_date')->orderByDesc('id')->paginate(15)->withQueryString();
                if ($hasDelaysTable) {
                    $delayEvents = MealDeliveryDelay::with(['mealSchedule.dietPlan.dietRequest.patient', 'reportedBy'])
                        ->latest('reported_at')
                        ->take(20)
                        ->get();
                }
                break;

            case 'cancellations':
                $query = DietRequest::with(['patient', 'doctor', 'cancelledBy', 'discontinuedBy', 'dietPlan.discontinuedBy'])
                    ->where(function ($q) {
                        $q->whereIn('status', ['Cancelled', 'Discontinued', 'Rejected'])
                            ->orWhere('cancellation_review_required', true)
                            ->orWhereHas('dietPlan', fn ($pq) => $pq->whereIn('status', ['Discontinued', 'Superseded']));
                    });
                if ($search !== '') {
                    $query->where(function ($q) use ($search) {
                        $q->where('request_no', 'like', "%{$search}%")
                            ->orWhere('cancellation_reason', 'like', "%{$search}%")
                            ->orWhere('discontinued_reason', 'like', "%{$search}%")
                            ->orWhereHas('patient', fn ($p) => $p->where('last_name', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%"));
                    });
                }
                if ($dateFrom) {
                    $query->whereDate('updated_at', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $query->whereDate('updated_at', '<=', $dateTo);
                }
                $records = $query->latest('updated_at')->paginate(15)->withQueryString();
                break;

            case 'audit':
                $query = ActivityLog::with('user')
                    ->where('module', 'Diet & Nutrition');
                if ($search !== '') {
                    $query->where(function ($q) use ($search) {
                        $q->where('action', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                }
                if ($dietitianId) {
                    $query->where('user_id', $dietitianId);
                }
                if ($staffId) {
                    $query->where('user_id', $staffId);
                }
                if ($dateFrom) {
                    $query->whereDate('logged_at', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $query->whereDate('logged_at', '<=', $dateTo);
                }
                $records = $query->orderByDesc('logged_at')->orderByDesc('id')->paginate(20)->withQueryString();
                break;
        }

        $dietitians = User::whereHas('roles', fn ($q) => $q->where('slug', 'dietitian'))->orderBy('name')->get(['id', 'name']);
        $dnmsStaffList = User::whereHas('roles', fn ($q) => $q->where('slug', 'dnms-staff'))->orderBy('name')->get(['id', 'name']);
        $isSuperAdmin = $user->hasRole('super_admin');

        return view('diet.monitoring.index', compact(
            'activeTab',
            'stats',
            'tabCounts',
            'records',
            'delayEvents',
            'dietitians',
            'dnmsStaffList',
            'isSuperAdmin'
        ));
    }
}
