<?php

namespace App\Services\Backup;

use App\Models\ActivityLog;
use App\Models\BackupRestoration;
use App\Models\BackupRun;
use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use ZipArchive;

class BackupService
{
    public function __construct(
        protected BackupRunnerInterface $runner,
        protected SettingsService $settings,
        protected ?BackupRestoreRunnerInterface $restoreRunner = null
    ) {
        $this->restoreRunner ??= app(BackupRestoreRunnerInterface::class);
    }

    /**
     * Execute a database backup (optionally bundling clinical uploads/radiology images and encrypting at rest).
     */
    public function runBackup(
        string $triggerType = 'manual',
        ?int $userId = null,
        bool $encrypt = true,
        bool $includeClinicalFiles = false
    ): BackupRun {
        $backupRun = BackupRun::create([
            'trigger_type'            => $triggerType,
            'backup_scope'            => $includeClinicalFiles ? 'database_and_files' : 'database',
            'is_encrypted'            => $encrypt,
            'includes_clinical_files' => $includeClinicalFiles,
            'clinical_files_count'    => 0,
            'storage_disk'            => config('filesystems.backup_disk', 'local'),
            'status'                  => 'running',
            'started_at'              => now(),
            'triggered_by'            => $userId,
        ]);

        $backupDir = storage_path('app/backups');
        if (! File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0750, true);
        }

        $baseName        = sprintf('backup_%s_%06d', now()->format('Y-m-d_His'), $backupRun->id);
        $rawSqlPath      = $backupDir . DIRECTORY_SEPARATOR . $baseName . '.sql';
        $result          = $this->runner->dump($rawSqlPath);

        if (! $result['success']) {
            $backupRun->update([
                'status'        => 'failed',
                'error_summary' => mb_substr((string) ($result['error'] ?? 'Unknown error'), 0, 950),
                'finished_at'   => now(),
            ]);

            $this->logBackupEvent(
                userId: $userId,
                action: 'Database Backup Failed',
                description: sprintf('Database backup failed for run #%d (%s). Error: %s', $backupRun->id, $triggerType, $backupRun->error_summary),
                severity: ActivityLog::SEVERITY_CRITICAL,
                result: ActivityLog::RESULT_FAILED,
                loggable: $backupRun
            );

            return $backupRun;
        }

        $workingPath        = $rawSqlPath;
        $finalExtension     = 'sql';
        $clinicalFilesCount = 0;

        try {
            // Optional clinical files & radiology imaging bundling via ZipArchive
            if ($includeClinicalFiles && class_exists(ZipArchive::class)) {
                $zipPath = $backupDir . DIRECTORY_SEPARATOR . $baseName . '.zip';
                $zip     = new ZipArchive();
                if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                    $zip->addFile($rawSqlPath, 'database/' . basename($rawSqlPath));

                    foreach ($this->clinicalUploadDirectories() as $label => $dirPath) {
                        if (! is_dir($dirPath)) {
                            continue;
                        }
                        foreach (File::allFiles($dirPath) as $file) {
                            $rel = str_replace('\\', '/', $file->getRelativePathname());
                            $zip->addFile($file->getRealPath(), "clinical_files/{$label}/{$rel}");
                            $clinicalFilesCount++;
                        }
                    }

                    $zip->close();
                    @unlink($rawSqlPath);
                    $workingPath    = $zipPath;
                    $finalExtension = 'zip';
                }
            }

            // Optional at-rest encryption (AES-256-CBC via Laravel APP_KEY)
            if ($encrypt) {
                $plainBytes     = file_get_contents($workingPath);
                $encryptedText  = Crypt::encryptString(base64_encode((string) $plainBytes));
                $encPath        = $backupDir . DIRECTORY_SEPARATOR . $baseName . '.' . $finalExtension . '.enc';
                file_put_contents($encPath, $encryptedText);
                @unlink($workingPath);
                $workingPath    = $encPath;
            }

            $finalSize = filesize($workingPath) ?: 0;
            $finalHash = hash_file('sha256', $workingPath);
            $relPath   = 'backups/' . basename($workingPath);

            $backupRun->update([
                'status'                  => 'success',
                'file_path'               => $relPath,
                'file_size'               => $finalSize,
                'checksum_sha256'         => $finalHash,
                'verified_at'             => now(),
                'verification_status'     => 'verified',
                'clinical_files_count'    => $clinicalFilesCount,
                'includes_clinical_files' => $includeClinicalFiles && $finalExtension === 'zip',
                'is_encrypted'            => $encrypt,
                'finished_at'             => now(),
            ]);

            $this->logBackupEvent(
                userId: $userId,
                action: 'Database Backup Completed',
                description: sprintf(
                    'Backup #%d completed [%s] (%s, scope: %s, encrypted: %s, clinical files: %d). Trigger: %s.',
                    $backupRun->id,
                    basename($relPath),
                    $backupRun->formatted_size,
                    $backupRun->backup_scope,
                    $encrypt ? 'yes' : 'no',
                    $clinicalFilesCount,
                    $triggerType
                ),
                severity: ActivityLog::SEVERITY_INFO,
                result: ActivityLog::RESULT_SUCCESS,
                loggable: $backupRun
            );
        } catch (\Throwable $e) {
            if (is_file($rawSqlPath)) {
                @unlink($rawSqlPath);
            }
            if (is_file($workingPath)) {
                @unlink($workingPath);
            }

            $backupRun->update([
                'status'        => 'failed',
                'error_summary' => mb_substr('Backup post-processing failed: ' . $e->getMessage(), 0, 950),
                'finished_at'   => now(),
            ]);

            $this->logBackupEvent(
                userId: $userId,
                action: 'Database Backup Failed',
                description: sprintf('Backup post-processing failed for run #%d: %s', $backupRun->id, $backupRun->error_summary),
                severity: ActivityLog::SEVERITY_CRITICAL,
                result: ActivityLog::RESULT_FAILED,
                loggable: $backupRun
            );
        }

        return $backupRun;
    }

    /**
     * Validate integrity of a stored backup artifact using its recorded SHA-256 checksum.
     *
     * @return array{valid: bool, status: string, message: string, actual_checksum: ?string}
     */
    public function verifyIntegrity(BackupRun $backupRun, ?int $userId = null): array
    {
        if (! $backupRun->file_path || $backupRun->pruned_at !== null) {
            $backupRun->update(['verified_at' => now(), 'verification_status' => 'missing']);
            return [
                'valid'           => false,
                'status'          => 'missing',
                'message'         => 'Backup file has been pruned or has no recorded file path.',
                'actual_checksum' => null,
            ];
        }

        $fullPath = storage_path('app/' . $backupRun->file_path);
        if (! is_file($fullPath) || filesize($fullPath) === 0) {
            $backupRun->update(['verified_at' => now(), 'verification_status' => 'missing']);
            return [
                'valid'           => false,
                'status'          => 'missing',
                'message'         => 'Backup artifact is missing or empty on disk.',
                'actual_checksum' => null,
            ];
        }

        $actualChecksum = hash_file('sha256', $fullPath);
        $valid          = ! empty($backupRun->checksum_sha256) && hash_equals((string) $backupRun->checksum_sha256, $actualChecksum);

        $status = $valid ? 'verified' : 'mismatch';
        $backupRun->update([
            'verified_at'         => now(),
            'verification_status' => $status,
        ]);

        $this->logBackupEvent(
            userId: $userId,
            action: $valid ? 'Backup Integrity Verified' : 'Backup Integrity Mismatch Detected',
            description: sprintf(
                'Integrity check for backup #%d [%s]: %s.',
                $backupRun->id,
                basename($backupRun->file_path),
                $valid ? 'SHA-256 checksum matched.' : 'SHA-256 checksum MISMATCH detected.'
            ),
            severity: $valid ? ActivityLog::SEVERITY_INFO : ActivityLog::SEVERITY_CRITICAL,
            result: $valid ? ActivityLog::RESULT_SUCCESS : ActivityLog::RESULT_FAILED,
            loggable: $backupRun
        );

        return [
            'valid'           => $valid,
            'status'          => $status,
            'message'         => $valid
                ? 'Backup integrity verified. SHA-256 checksum matches stored archive.'
                : 'Integrity check FAILED: SHA-256 checksum does not match recorded hash.',
            'actual_checksum' => $actualChecksum,
        ];
    }

    /**
     * Record an authorized backup file download in the run log and Audit Logs.
     */
    public function recordDownload(BackupRun $backupRun, ?int $userId = null, ?string $ip = null): void
    {
        $backupRun->increment('download_count');
        $backupRun->update(['last_downloaded_at' => now()]);

        $this->logBackupEvent(
            userId: $userId,
            action: 'Backup File Downloaded',
            description: sprintf('Authorized download of backup #%d [%s].', $backupRun->id, basename((string) $backupRun->file_path)),
            severity: ActivityLog::SEVERITY_WARNING,
            result: ActivityLog::RESULT_SUCCESS,
            loggable: $backupRun,
            ip: $ip
        );
    }

    /**
     * Validate and execute a confirmation-gated database restoration.
     */
    public function restoreBackup(
        BackupRun $backupRun,
        int $userId,
        string $confirmationPhrase,
        string $reason,
        ?string $ip = null
    ): BackupRestoration {
        $expectedPhrase = 'RESTORE #' . $backupRun->id;

        $restoration = BackupRestoration::create([
            'backup_run_id'              => $backupRun->id,
            'status'                     => BackupRestoration::STATUS_VALIDATING,
            'confirmed_by'               => $userId,
            'confirmation_phrase'        => $confirmationPhrase,
            'reason'                     => $reason,
            'pre_restore_checksum_valid' => false,
            'started_at'                 => now(),
            'ip_address'                 => $ip,
        ]);

        if (trim($confirmationPhrase) !== $expectedPhrase) {
            $restoration->update([
                'status'        => BackupRestoration::STATUS_BLOCKED,
                'error_summary' => "Confirmation phrase mismatch. Expected exact phrase [{$expectedPhrase}].",
                'finished_at'   => now(),
            ]);

            $this->logBackupEvent(
                userId: $userId,
                action: 'Database Restoration Blocked',
                description: sprintf('Restoration blocked for backup #%d due to invalid confirmation phrase.', $backupRun->id),
                severity: ActivityLog::SEVERITY_WARNING,
                result: ActivityLog::RESULT_BLOCKED,
                loggable: $restoration,
                ip: $ip
            );

            return $restoration;
        }

        // Pre-restore integrity validation
        $integrity = $this->verifyIntegrity($backupRun, $userId);
        if (! $integrity['valid']) {
            $restoration->update([
                'status'                     => BackupRestoration::STATUS_BLOCKED,
                'pre_restore_checksum_valid' => false,
                'error_summary'              => 'Pre-restore integrity check failed: ' . $integrity['message'],
                'finished_at'                => now(),
            ]);

            $this->logBackupEvent(
                userId: $userId,
                action: 'Database Restoration Blocked',
                description: sprintf('Restoration blocked for backup #%d: %s', $backupRun->id, $integrity['message']),
                severity: ActivityLog::SEVERITY_CRITICAL,
                result: ActivityLog::RESULT_BLOCKED,
                loggable: $restoration,
                ip: $ip
            );

            return $restoration;
        }

        $restoration->update([
            'status'                     => BackupRestoration::STATUS_RUNNING,
            'pre_restore_checksum_valid' => true,
        ]);

        $tempFiles = [];
        try {
            $sourcePath = storage_path('app/' . $backupRun->file_path);
            $workPath   = $sourcePath;

            // Decrypt if encrypted
            if ($backupRun->is_encrypted || str_ends_with($sourcePath, '.enc')) {
                $encContents = file_get_contents($sourcePath);
                $decoded     = base64_decode(Crypt::decryptString((string) $encContents), true);
                if ($decoded === false) {
                    throw new \RuntimeException('Decrypted backup payload is corrupted.');
                }
                $decExt  = str_contains(basename($sourcePath), '.zip.') ? '.zip' : '.sql';
                $decPath = tempnam(sys_get_temp_dir(), 'hims_dec_') . $decExt;
                file_put_contents($decPath, $decoded);
                $tempFiles[] = $decPath;
                $workPath    = $decPath;
            }

            // Extract SQL from ZIP if bundled with clinical files
            if (str_ends_with(strtolower($workPath), '.zip')) {
                if (! class_exists(ZipArchive::class)) {
                    throw new \RuntimeException('PHP ZipArchive extension is required to restore bundled archives.');
                }
                $zip = new ZipArchive();
                if ($zip->open($workPath) !== true) {
                    throw new \RuntimeException('Unable to open bundled backup ZIP archive.');
                }

                $sqlEntryName = null;
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entryName = $zip->getNameIndex($i);
                    if (is_string($entryName) && str_ends_with(strtolower($entryName), '.sql')) {
                        $sqlEntryName = $entryName;
                        break;
                    }
                }

                if (! $sqlEntryName) {
                    $zip->close();
                    throw new \RuntimeException('No SQL dump found inside backup archive.');
                }

                $extractedSql = tempnam(sys_get_temp_dir(), 'hims_sql_') . '.sql';
                file_put_contents($extractedSql, (string) $zip->getFromName($sqlEntryName));
                $zip->close();
                $tempFiles[] = $extractedSql;
                $workPath    = $extractedSql;
            }

            $runResult = $this->restoreRunner->restore($workPath);

            if ($runResult['success']) {
                $restoration->update([
                    'status'      => BackupRestoration::STATUS_COMPLETED,
                    'finished_at' => now(),
                ]);

                $this->logBackupEvent(
                    userId: $userId,
                    action: 'Database Restoration Completed',
                    description: sprintf('Database restored from verified backup #%d [%s]. Reason: %s', $backupRun->id, basename((string) $backupRun->file_path), $reason),
                    severity: ActivityLog::SEVERITY_CRITICAL,
                    result: ActivityLog::RESULT_SUCCESS,
                    loggable: $restoration,
                    ip: $ip
                );
            } else {
                $restoration->update([
                    'status'        => BackupRestoration::STATUS_FAILED,
                    'error_summary' => mb_substr((string) ($runResult['error'] ?? 'Unknown restoration error'), 0, 950),
                    'finished_at'   => now(),
                ]);

                $this->logBackupEvent(
                    userId: $userId,
                    action: 'Database Restoration Failed',
                    description: sprintf('Database restoration failed for backup #%d: %s', $backupRun->id, $restoration->error_summary),
                    severity: ActivityLog::SEVERITY_CRITICAL,
                    result: ActivityLog::RESULT_FAILED,
                    loggable: $restoration,
                    ip: $ip
                );
            }
        } catch (\Throwable $e) {
            $restoration->update([
                'status'        => BackupRestoration::STATUS_FAILED,
                'error_summary' => mb_substr($e->getMessage(), 0, 950),
                'finished_at'   => now(),
            ]);

            $this->logBackupEvent(
                userId: $userId,
                action: 'Database Restoration Failed',
                description: sprintf('Database restoration exception for backup #%d: %s', $backupRun->id, $restoration->error_summary),
                severity: ActivityLog::SEVERITY_CRITICAL,
                result: ActivityLog::RESULT_FAILED,
                loggable: $restoration,
                ip: $ip
            );
        } finally {
            foreach ($tempFiles as $tmp) {
                if (is_file($tmp)) {
                    @unlink($tmp);
                }
            }
        }

        return $restoration;
    }

    /**
     * Prune backups older than configured retention period.
     * Guaranteed to preserve at least 3 latest successful backups.
     */
    public function pruneOldBackups(?int $userId = null): int
    {
        $retentionDays = (int) $this->settings->get('backup.retention_days', 30);
        $cutoff        = now()->subDays($retentionDays);

        $keepIds = BackupRun::where('status', 'success')
            ->orderByDesc('id')
            ->take(3)
            ->pluck('id')
            ->all();

        $candidates = BackupRun::where('status', 'success')
            ->whereNull('pruned_at')
            ->where('created_at', '<', $cutoff)
            ->whereNotIn('id', $keepIds)
            ->get();

        $prunedCount = 0;
        foreach ($candidates as $run) {
            if ($run->file_path) {
                $fullPath = storage_path('app/' . $run->file_path);
                if (File::exists($fullPath)) {
                    @File::delete($fullPath);
                }
            }
            $run->update(['pruned_at' => now()]);
            $prunedCount++;
        }

        if ($prunedCount > 0) {
            $this->logBackupEvent(
                userId: $userId,
                action: 'Expired Backups Pruned',
                description: sprintf('Pruned %d expired backup archive(s) older than %d days.', $prunedCount, $retentionDays),
                severity: ActivityLog::SEVERITY_INFO,
                result: ActivityLog::RESULT_SUCCESS
            );
        }

        return $prunedCount;
    }

    /**
     * Report real clinical upload & radiology storage statistics so backup scope is transparent.
     *
     * @return array{directories: array<string, array{path: string, file_count: int, size_bytes: int}>, total_files: int, total_size_mb: float}
     */
    public function getClinicalStorageOverview(): array
    {
        $dirs       = [];
        $totalFiles = 0;
        $totalBytes = 0;

        foreach ($this->clinicalUploadDirectories() as $label => $dirPath) {
            $count = 0;
            $bytes = 0;
            if (is_dir($dirPath)) {
                foreach (File::allFiles($dirPath) as $file) {
                    $count++;
                    $bytes += $file->getSize();
                }
            }
            $dirs[$label] = [
                'path'       => 'storage/app/' . ltrim(str_replace([storage_path('app'), '\\'], ['', '/'], $dirPath), '/'),
                'file_count' => $count,
                'size_bytes' => $bytes,
            ];
            $totalFiles += $count;
            $totalBytes += $bytes;
        }

        return [
            'directories'   => $dirs,
            'total_files'   => $totalFiles,
            'total_size_mb' => round($totalBytes / 1048576, 2),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function clinicalUploadDirectories(): array
    {
        return [
            'radiology_images' => storage_path('app/public/radiology'),
            'clinical_uploads' => storage_path('app/public/clinical'),
            'branding_assets'  => storage_path('app/branding'),
        ];
    }

    protected function logBackupEvent(
        ?int $userId,
        string $action,
        string $description,
        string $severity,
        string $result,
        ?\Illuminate\Database\Eloquent\Model $loggable = null,
        ?string $ip = null
    ): void {
        try {
            ActivityLog::create([
                'user_id'           => $userId,
                'actor_type'        => $userId ? 'user' : 'system',
                'action'            => $action,
                'module'            => ActivityLog::MODULE_BACKUP,
                'activity_category' => 'System Administration',
                'description'       => $description,
                'loggable_type'     => $loggable ? get_class($loggable) : null,
                'loggable_id'       => $loggable?->getKey(),
                'ip_address'        => $ip ?? (app()->runningInConsole() ? null : request()->ip()),
                'severity'          => $severity,
                'result'            => $result,
                'logged_at'         => now(),
            ]);
        } catch (\Throwable $e) {}
    }
}
