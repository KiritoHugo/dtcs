<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SubsystemHealthCheck;
use App\Services\Monitoring\DatabaseMonitoringService;
use App\Services\Monitoring\IntegrationMonitoringService;
use App\Services\Monitoring\SubsystemHealthService;
use App\Services\Monitoring\SystemPerformanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SystemMonitoringController extends Controller
{
    public function __construct(
        protected SubsystemHealthService $healthService,
        protected SystemPerformanceService $performanceService,
        protected DatabaseMonitoringService $databaseService,
        protected IntegrationMonitoringService $integrationService
    ) {}

    /**
     * 3.1 Subsystem Health Monitoring (LIS, RIS, PMS, SORS, DNMS).
     */
    public function subsystems(Request $request): View
    {
        $forceRefresh = $request->boolean('refresh');
        $overview     = $this->healthService->getHealthOverview($forceRefresh, Auth::id());

        $recentChecks = Schema::hasTable('subsystem_health_checks')
            ? SubsystemHealthCheck::orderByDesc('checked_at')->limit(20)->get()
            : collect();

        return view('super_admin.monitoring.subsystems', compact('overview', 'recentChecks'));
    }

    /**
     * Trigger a fresh health check across all 5 DTCS subsystems.
     */
    public function refreshSubsystems(): RedirectResponse
    {
        $overview = $this->healthService->getHealthOverview(true, Auth::id());
        $op       = $overview['summary']['operational'];
        $total    = $overview['summary']['total'];

        return redirect()
            ->route('super-admin.monitoring.subsystems')
            ->with('success', "Live health checks completed: {$op}/{$total} subsystems Operational.");
    }

    /**
     * 3.2 System Performance Monitoring.
     */
    public function performance(Request $request): View
    {
        $forceRefresh = $request->boolean('refresh');
        $metrics      = $this->performanceService->getPerformanceOverview($forceRefresh);

        return view('super_admin.monitoring.performance', compact('metrics'));
    }

    /**
     * 3.3 Database Monitoring (strictly read-only).
     */
    public function database(Request $request): View
    {
        $forceRefresh = $request->boolean('refresh');
        $db           = $this->databaseService->getOverview($forceRefresh);

        return view('super_admin.monitoring.database', compact('db'));
    }

    /**
     * 3.4 Integration Monitoring.
     */
    public function integrations(): View
    {
        $overview = $this->integrationService->getOverview();

        return view('super_admin.monitoring.integrations', compact('overview'));
    }

    /**
     * Run a read-only connectivity probe against the PMS Supply Request REST API.
     */
    public function probePmsSupplyApi(): RedirectResponse
    {
        $probe = $this->integrationService->probePmsSupplyApi(Auth::id());

        if ($probe['ok']) {
            return redirect()
                ->route('super-admin.monitoring.integrations')
                ->with('success', "PMS Supply Request API responded HTTP {$probe['http_status']} in {$probe['latency_ms']} ms (read-only catalog check).");
        }

        return redirect()
            ->route('super-admin.monitoring.integrations')
            ->with('error', 'PMS Supply Request API connectivity check failed: ' . ($probe['error'] ?? 'Unable to reach endpoint.'));
    }
}
