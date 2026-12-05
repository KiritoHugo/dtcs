<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BackupRun extends Model
{
    protected $table = 'backup_runs';

    protected $fillable = [
        'trigger_type',
        'backup_scope',
        'is_encrypted',
        'includes_clinical_files',
        'clinical_files_count',
        'status',
        'file_path',
        'storage_disk',
        'file_size',
        'checksum_sha256',
        'verified_at',
        'verification_status',
        'started_at',
        'finished_at',
        'error_summary',
        'pruned_at',
        'download_count',
        'last_downloaded_at',
        'triggered_by',
    ];

    protected $casts = [
        'is_encrypted'            => 'boolean',
        'includes_clinical_files' => 'boolean',
        'clinical_files_count'    => 'integer',
        'file_size'               => 'integer',
        'download_count'          => 'integer',
        'verified_at'             => 'datetime',
        'started_at'              => 'datetime',
        'finished_at'             => 'datetime',
        'pruned_at'               => 'datetime',
        'last_downloaded_at'      => 'datetime',
    ];

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by')->withTrashed();
    }

    public function restorations(): HasMany
    {
        return $this->hasMany(BackupRestoration::class, 'backup_run_id')->orderByDesc('id');
    }

    public function getFormattedSizeAttribute(): string
    {
        if (! $this->file_size) {
            return '—';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($this->file_size, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, 2) . ' ' . $units[$pow];
    }

    public function isAvailableOnDisk(): bool
    {
        if (! $this->file_path || $this->pruned_at !== null || $this->status !== 'success') {
            return false;
        }

        return is_file(storage_path('app/' . $this->file_path));
    }
}
