<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\Monitoring\SuperAdminDashboardService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected SuperAdminDashboardService $dashboardService
    ) {}

    /**
     * Render the redesigned Super Admin System Administration & Analytics Dashboard.
     */
    public function index(Request $request): View
    {
        [$range, $dateFrom, $dateTo, $filterError] = $this->resolveValidatedFilters($request);

        $dashboard = $this->dashboardService->buildDashboardPayload($range, $dateFrom, $dateTo);

        return view('super_admin.dashboard', [
            'dashboard'    => $dashboard,
            'accountStats' => $dashboard['accountStats'],
            'filterError'  => $filterError,
        ]);
    }

    /**
     * Permission-protected JSON analytics endpoint for asynchronous date-filter refresh with skeleton states.
     */
    public function analyticsData(Request $request): JsonResponse
    {
        $validator = $this->makeFilterValidator($request);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $range    = (string) $request->query('range', '7d');
        $dateFrom = $request->query('date_from');
        $dateTo   = $request->query('date_to');

        if ($range === 'custom' && $dateFrom && $dateTo) {
            $spanDays = Carbon::parse($dateFrom)->diffInDays(Carbon::parse($dateTo)) + 1;
            if ($spanDays > SuperAdminDashboardService::MAX_CUSTOM_RANGE_DAYS) {
                return response()->json([
                    'message' => 'Custom date range cannot exceed ' . SuperAdminDashboardService::MAX_CUSTOM_RANGE_DAYS . ' days.',
                    'errors'  => ['date_to' => ['Custom date range cannot exceed ' . SuperAdminDashboardService::MAX_CUSTOM_RANGE_DAYS . ' days.']],
                ], 422);
            }
        }

        return response()->json(
            $this->dashboardService->buildAnalyticsSlice($range, $dateFrom, $dateTo)
        );
    }

    /**
     * Validate and resolve query filters safely for SSR dashboard rendering.
     *
     * @return array{0: string, 1: ?string, 2: ?string, 3: ?string}
     */
    protected function resolveValidatedFilters(Request $request): array
    {
        $range    = (string) $request->query('range', '7d');
        $dateFrom = $request->query('date_from');
        $dateTo   = $request->query('date_to');

        if (! $request->hasAny(['range', 'date_from', 'date_to'])) {
            return ['7d', null, null, null];
        }

        $validator = $this->makeFilterValidator($request);
        if ($validator->fails()) {
            return ['7d', null, null, $validator->errors()->first()];
        }

        if ($range === 'custom' && $dateFrom && $dateTo) {
            $spanDays = Carbon::parse($dateFrom)->diffInDays(Carbon::parse($dateTo)) + 1;
            if ($spanDays > SuperAdminDashboardService::MAX_CUSTOM_RANGE_DAYS) {
                return [
                    '7d',
                    null,
                    null,
                    'Custom date range cannot exceed ' . SuperAdminDashboardService::MAX_CUSTOM_RANGE_DAYS . ' days. Showing Last 7 Days instead.',
                ];
            }
        }

        return [$range, $dateFrom, $dateTo, null];
    }

    protected function makeFilterValidator(Request $request): \Illuminate\Contracts\Validation\Validator
    {
        return Validator::make($request->query(), [
            'range'     => ['nullable', 'string', 'in:today,7d,30d,custom'],
            'date_from' => ['required_if:range,custom', 'nullable', 'date'],
            'date_to'   => ['required_if:range,custom', 'nullable', 'date', 'after_or_equal:date_from'],
        ], [
            'date_from.required_if'  => 'Please provide a start date for custom range filtering.',
            'date_to.required_if'    => 'Please provide an end date for custom range filtering.',
            'date_to.after_or_equal' => 'End date must be on or after the start date.',
        ]);
    }
}
