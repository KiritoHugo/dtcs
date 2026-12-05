<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\Monitoring\SystemAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemAnalyticsController extends Controller
{
    public function __construct(
        protected SystemAnalyticsService $analyticsService
    ) {}

    /**
     * 4.1 Centralized DTCS System Analytics.
     */
    public function index(Request $request): View
    {
        $range    = (string) $request->query('range', '7d');
        $dateFrom = $request->query('date_from');
        $dateTo   = $request->query('date_to');

        if (! in_array($range, ['today', '7d', '30d', 'custom'], true)) {
            $range = '7d';
        }

        $analytics = $this->analyticsService->buildAnalytics($range, $dateFrom, $dateTo);

        return view('super_admin.analytics.index', compact('analytics'));
    }
}
