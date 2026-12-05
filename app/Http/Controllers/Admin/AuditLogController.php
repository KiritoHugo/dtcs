<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * AuditLogController — Read-only view of system activity logs.
 *
 * No create/edit/update/destroy — audit trail is append-only.
 */
class AuditLogController extends Controller
{
    /**
     * Display paginated audit log with filtering by user, role, module, severity, and date.
     *
     * All counts use SQL COUNT queries — no full-table PHP collection iteration.
     * This ensures the page remains fast even with millions of audit records.
     */
    public function index(Request $request): View
    {
        $operationalAdminModules = array_values(array_diff(
            ActivityLog::ADMIN_MODULES,
            ActivityLog::SUPER_ADMIN_MODULES
        ));

        $baseScope = ActivityLog::where(function ($q) {
            $q->whereNull('module')
              ->orWhereNotIn('module', ActivityLog::SUPER_ADMIN_MODULES);
        });

        $query = (clone $baseScope)
            ->with(['user.roles'])
            ->orderBy('created_at', 'desc');

        // --- Search by User Name ---
        if ($search = trim($request->input('search', ''))) {
            $query->whereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%"));
        }

        // --- Role Filter ---
        if ($roleId = $request->input('role')) {
            $query->whereHas('user.roles', fn($r) => $r->where('roles.id', $roleId));
        }

        // --- Module Filter (strictly ignores Super Admin vault modules) ---
        if ($module = $request->input('module')) {
            if (in_array($module, ActivityLog::SUPER_ADMIN_MODULES, true)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('module', $module);
            }
        }

        // --- Severity Filter ---
        if ($severity = $request->input('severity')) {
            $query->where('severity', $severity);
        }

        // --- Date Filter ---
        if ($date = $request->input('date')) {
            match ($date) {
                'today'     => $query->where('created_at', '>=', now()->startOfDay()),
                'yesterday' => $query->whereBetween('created_at', [now()->subDay()->startOfDay(), now()->subDay()->endOfDay()]),
                '7_days'    => $query->where('created_at', '>=', now()->subDays(7)->startOfDay()),
                '30_days'   => $query->where('created_at', '>=', now()->subDays(30)->startOfDay()),
                'this_year' => $query->where('created_at', '>=', now()->startOfYear()),
                default     => null,
            };
        }

        $logs = $query->paginate(25)->withQueryString();

        // ── Summary statistics (SQL COUNT scoped strictly to operational modules) ──
        $totalEvents       = (clone $baseScope)->count();
        $authEvents        = (clone $baseScope)->where('module', ActivityLog::MODULE_AUTH)->count();
        $clinicalEvents    = (clone $baseScope)->whereIn('module', ActivityLog::CLINICAL_MODULES)->count();
        $adminSystemEvents = (clone $baseScope)->whereIn('module', $operationalAdminModules)->count();

        // Any operational events that don't fit the defined categories
        $uncategorizedEvents = max(0, $totalEvents - $authEvents - $clinicalEvents - $adminSystemEvents);

        // ── Dropdown data ──
        $roles = Role::orderBy('name')->get();

        // Build ordered operational module list for filter dropdown (excludes Super Admin platform modules)
        $moduleOptions = array_merge(
            [ActivityLog::MODULE_AUTH],
            ActivityLog::CLINICAL_MODULES,
            $operationalAdminModules,
        );

        return view('admin.audit-logs.index', compact(
            'logs',
            'totalEvents',
            'authEvents',
            'clinicalEvents',
            'adminSystemEvents',
            'uncategorizedEvents',
            'roles',
            'moduleOptions'
        ));
    }

    /**
     * Show a single operational audit log entry in detail.
     * Super Admin platform security/vault logs are strictly forbidden here.
     */
    public function show(ActivityLog $auditLog): View
    {
        if ($auditLog->module !== null && in_array($auditLog->module, ActivityLog::SUPER_ADMIN_MODULES, true)) {
            abort(403, 'Platform security and governance audit records are restricted to Super Admin Audit Vault.');
        }

        $auditLog->load('user.roles');

        return view('admin.audit-logs.show', compact('auditLog'));
    }
}
