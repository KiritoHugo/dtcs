<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\BackupRestoration;
use App\Models\BackupRun;
use App\Services\Backup\BackupService;
use App\Services\Settings\SettingsRegistry;
use App\Services\Settings\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(
        protected BackupService $backupService,
        protected SettingsService $settings
    ) {}

    /**
     * Display centralized Backup & Recovery operations, schedule settings, and restoration history.
     */
    public function index(): View
    {
        $backupRuns = BackupRun::with('triggeredBy')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'backup_page');

        $restorations = BackupRestoration::with(['backupRun', 'confirmedBy'])
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'restore_page');

        $availableBackups = BackupRun::where('status', 'success')
            ->whereNull('pruned_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (BackupRun $r) => $r->isAvailableOnDisk())
            ->values();

        $stats = [
            'total'        => BackupRun::count(),
            'successful'   => BackupRun::where('status', 'success')->count(),
            'failed'       => BackupRun::where('status', 'failed')->count(),
            'last_run'     => BackupRun::orderByDesc('id')->first(),
            'restorations' => BackupRestoration::count(),
        ];

        $schedule = [
            'enabled'        => (bool) $this->settings->get('backup.enabled', false),
            'time'           => (string) $this->settings->get('backup.time', '02:00'),
            'retention_days' => (int) $this->settings->get('backup.retention_days', 30),
        ];

        $clinicalStorage = $this->backupService->getClinicalStorageOverview();
        $offsiteConfigured = (string) config('filesystems.backup_disk', 'local') !== 'local';

        return view('super_admin.backup.index', compact(
            'backupRuns',
            'restorations',
            'availableBackups',
            'stats',
            'schedule',
            'clinicalStorage',
            'offsiteConfigured'
        ));
    }

    /**
     * Trigger a real protected backup (database or database + clinical files, encrypted by default).
     */
    public function trigger(Request $request): RedirectResponse
    {
        $encrypt              = $request->has('encrypt') ? $request->boolean('encrypt') : true;
        $includeClinicalFiles = $request->boolean('include_clinical_files', false);

        $run = $this->backupService->runBackup('manual', Auth::id(), $encrypt, $includeClinicalFiles);

        if ($run->status === 'success') {
            return back()->with('success', sprintf(
                'Backup #%d completed successfully [%s] (%s, %s). SHA-256: %s...',
                $run->id,
                basename((string) $run->file_path),
                $run->formatted_size,
                $run->is_encrypted ? 'Encrypted' : 'Plaintext',
                substr((string) $run->checksum_sha256, 0, 16)
            ));
        }

        return back()->with('error', 'Database backup failed: ' . $run->error_summary);
    }

    /**
     * Validate integrity of a backup file against its stored SHA-256 checksum.
     */
    public function verify(BackupRun $backupRun): RedirectResponse
    {
        $result = $this->backupService->verifyIntegrity($backupRun, Auth::id());

        return back()->with($result['valid'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Download an authorized backup archive with audit trail logging.
     */
    public function download(Request $request, BackupRun $backupRun): BinaryFileResponse|RedirectResponse
    {
        abort_if(! Auth::user()?->hasPermission('backup.download'), 403, 'Unauthorized to download backup files.');

        if (! $backupRun->isAvailableOnDisk()) {
            return back()->with('error', 'Backup file is no longer available on disk (pruned or missing).');
        }

        $fullPath = storage_path('app/' . $backupRun->file_path);
        $this->backupService->recordDownload($backupRun, Auth::id(), $request->ip());

        return response()->download($fullPath, basename($fullPath));
    }

    /**
     * Execute a confirmation-gated restoration from a verified backup.
     */
    public function restore(Request $request, BackupRun $backupRun): RedirectResponse
    {
        abort_if(! Auth::user()?->hasPermission('backup.restore'), 403, 'Unauthorized to restore database backups.');

        $validated = $request->validate([
            'confirmation_phrase' => ['required', 'string', 'max:120'],
            'reason'              => ['required', 'string', 'min:10', 'max:500'],
        ]);

        $restoration = $this->backupService->restoreBackup(
            $backupRun,
            (int) Auth::id(),
            $validated['confirmation_phrase'],
            $validated['reason'],
            $request->ip()
        );

        if ($restoration->status === BackupRestoration::STATUS_COMPLETED) {
            return back()->with('success', "Database restoration #{$restoration->id} from backup #{$backupRun->id} completed successfully.");
        }

        return back()->with('error', "Restoration #{$restoration->id} ({$restoration->status}): " . ($restoration->error_summary ?? 'Failed.'));
    }

    /**
     * Update scheduled backup & retention settings cleanly.
     */
    public function updateSchedule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'backup_enabled'        => ['nullable', 'boolean'],
            'backup_time'           => ['required', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'backup_retention_days' => ['required', 'integer', 'min:1', 'max:365'],
            'reason'                => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $this->settings->updateMany([
            'backup.enabled'        => $request->boolean('backup_enabled'),
            'backup.time'           => $validated['backup_time'],
            'backup.retention_days' => (int) $validated['backup_retention_days'],
        ], SettingsRegistry::SCOPE_SUPER_ADMIN, Auth::id(), $validated['reason'], $request->ip());

        return back()->with('success', 'Automatic backup schedule and retention policy updated successfully.');
    }

    /**
     * Run manual pruning of expired backups (always keeps latest 3 successful backups).
     */
    public function prune(): RedirectResponse
    {
        $count = $this->backupService->pruneOldBackups(Auth::id());
        return back()->with('info', "Pruning completed. {$count} expired backup(s) pruned. The 3 latest successful backups are always preserved.");
    }
}
