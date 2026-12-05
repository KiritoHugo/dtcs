<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubsystemHealthCheck extends Model
{
    public const STATUS_OPERATIONAL = 'Operational';
    public const STATUS_DEGRADED    = 'Degraded';
    public const STATUS_UNAVAILABLE = 'Unavailable';
    public const STATUS_UNKNOWN     = 'Unknown';

    protected $table = 'subsystem_health_checks';

    protected $fillable = [
        'subsystem_code',
        'subsystem_name',
        'status',
        'app_connected',
        'db_connected',
        'response_time_ms',
        'error_message',
        'details',
        'checked_at',
        'checked_by',
    ];

    protected $casts = [
        'app_connected'    => 'boolean',
        'db_connected'     => 'boolean',
        'response_time_ms' => 'integer',
        'details'          => 'array',
        'checked_at'       => 'datetime',
    ];

    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}
