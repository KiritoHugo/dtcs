<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditVaultController extends Controller
{
    /**
     * Display protected Audit Logs with full multi-dimensional filtering.
     */
    public function index(Request $request): View
    {
        // Deduplicate vault access log (at most once per 60s per Super Admin to avoid pagination noise)
        try {
            $dedupKey = 'audit_vault_view_' . (Auth::id() ?? 'guest');
            if (! Cache::has($dedupKey)) {
                Cache::put($dedupKey, true, 60);
                ActivityLog::create([
                    'user_id'           => Auth::id(),
                    'action'            => 'Audit Logs Accessed',
                    'module'            => ActivityLog::MODULE_AUDIT_VAULT,
                    'activity_category' => 'System Administration',
                    'description'       => 'Super Administrator accessed the protected Audit Logs repository.',
                    'ip_address'        => $request->ip(),
                    'severity'          => ActivityLog::SEVERITY_INFO,
                    'result'            => ActivityLog::RESULT_SUCCESS,
                    'logged_at'         => now(),
                ]);
            }
        } catch (\Throwable $e) {}

        $query = $this->buildFilteredQuery($request);

        $logs = $query->orderByDesc('logged_at')->orderByDesc('id')->paginate(25)->withQueryString();

        $modules    = ActivityLog::distinct()->pluck('module')->filter()->sort()->values();
        $roles      = Role::orderBy('name')->get();
        $users      = User::withTrashed()->orderBy('name')->get(['id', 'name', 'email', 'is_active', 'deleted_at']);
        $categories = ActivityLog::ACTIVITY_CATEGORIES;

        return view('super_admin.audit_vault.index', compact('logs', 'modules', 'roles', 'users', 'categories'));
    }

    /**
     * Show single audit log detail including redacted previous/new values and user agent.
     */
    public function show(ActivityLog $auditLog): View
    {
        $auditLog->load(['user.roles', 'loggable']);
        return view('super_admin.audit_vault.show', compact('auditLog'));
    }

    /**
     * Export filtered audit records to CSV (CSV-injection sanitized).
     */
    public function export(Request $request): StreamedResponse
    {
        try {
            ActivityLog::create([
                'user_id'           => Auth::id(),
                'action'            => 'Audit Vault Exported',
                'module'            => ActivityLog::MODULE_AUDIT_VAULT,
                'activity_category' => 'System Administration',
                'description'       => 'Super Administrator exported filtered audit trail records to CSV.',
                'ip_address'        => $request->ip(),
                'severity'          => ActivityLog::SEVERITY_WARNING,
                'result'            => ActivityLog::RESULT_SUCCESS,
                'logged_at'         => now(),
            ]);
        } catch (\Throwable $e) {}

        $query = $this->buildFilteredQuery($request);
        $filename = sprintf('dtcs_audit_logs_%s.csv', now()->format('Ymd_His'));

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'ID', 'Date & Time', 'Actor Type', 'User', 'Role at Event', 'Category',
                'Module', 'Activity', 'Status', 'Severity', 'IP Address', 'Description',
            ]);

            $query->orderByDesc('logged_at')->orderByDesc('id')->chunk(500, function ($records) use ($handle) {
                foreach ($records as $log) {
                    $roleName = $log->actor_role
                        ?: ($log->user?->primaryRoleModel()?->name ?? ($log->actor_type === 'system' ? 'System' : '—'));

                    fputcsv($handle, [
                        $log->id,
                        $log->logged_at?->toIso8601String() ?? '',
                        $log->actor_type ?? 'user',
                        $this->sanitizeCsvField($log->user?->name ?? 'System'),
                        $this->sanitizeCsvField($roleName),
                        $this->sanitizeCsvField($log->activity_category ?? ''),
                        $this->sanitizeCsvField($log->module),
                        $this->sanitizeCsvField($log->action),
                        $log->result,
                        $log->severity,
                        $log->ip_address ?? '',
                        $this->sanitizeCsvField($log->description),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    protected function buildFilteredQuery(Request $request)
    {
        $query = ActivityLog::with(['user.roles']);

        if ($request->filled('user_id')) {
            if ($request->query('user_id') === 'system') {
                $query->whereNull('user_id');
            } else {
                $query->where('user_id', $request->query('user_id'));
            }
        }

        if ($request->filled('role')) {
            $roleSlug = (string) $request->query('role');
            $roleName = Role::where('slug', $roleSlug)->value('name');
            $query->where(function ($q) use ($roleSlug, $roleName) {
                $q->whereHas('user.roles', fn ($rq) => $rq->where('slug', $roleSlug));
                if ($roleName) {
                    $q->orWhere('actor_role', $roleName);
                }
            });
        }

        if ($request->filled('category')) {
            $query->where('activity_category', $request->query('category'));
        }

        if ($request->filled('module')) {
            $query->where('module', $request->query('module'));
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->query('severity'));
        }

        if ($request->filled('result')) {
            $query->where('result', $request->query('result'));
        }

        if ($request->filled('ip_address')) {
            $query->where('ip_address', 'like', '%' . $request->query('ip_address') . '%');
        }

        if ($request->filled('date_from')) {
            $query->where('logged_at', '>=', $request->query('date_from') . ' 00:00:00');
        }
        if ($request->filled('date_to')) {
            $query->where('logged_at', '<=', $request->query('date_to') . ' 23:59:59');
        }

        if ($request->filled('search')) {
            $term = '%' . trim((string) $request->query('search')) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('action', 'like', $term)
                  ->orWhere('description', 'like', $term)
                  ->orWhere('module', 'like', $term)
                  ->orWhere('actor_role', 'like', $term)
                  ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', $term)->orWhere('email', 'like', $term));
            });
        }

        return $query;
    }

    protected function sanitizeCsvField(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }
}
