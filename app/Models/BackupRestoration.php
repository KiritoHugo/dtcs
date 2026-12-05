<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupRestoration extends Model
{
    public const STATUS_VALIDATING = 'validating';
    public const STATUS_RUNNING    = 'running';
    public const STATUS_COMPLETED  = 'completed';
    public const STATUS_FAILED     = 'failed';
    public const STATUS_BLOCKED    = 'blocked';

    protected $table = 'backup_restorations';

    protected $fillable = [
        'backup_run_id',
        'status',
        'confirmed_by',
        'confirmation_phrase',
        'reason',
        'pre_restore_checksum_valid',
        'started_at',
        'finished_at',
        'error_summary',
        'ip_address',
    ];

    protected $casts = [
        'pre_restore_checksum_valid' => 'boolean',
        'started_at'                 => 'datetime',
        'finished_at'                => 'datetime',
    ];

    public function backupRun(): BelongsTo
    {
        return $this->belongsTo(BackupRun::class, 'backup_run_id');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
