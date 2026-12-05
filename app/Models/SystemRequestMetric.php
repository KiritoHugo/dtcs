<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemRequestMetric extends Model
{
    public $timestamps = false;

    protected $table = 'system_request_metrics';

    protected $fillable = [
        'method',
        'path',
        'route_name',
        'status_code',
        'duration_ms',
        'is_error',
        'error_category',
        'error_message',
        'user_id',
        'ip_address',
        'recorded_at',
    ];

    protected $casts = [
        'status_code' => 'integer',
        'duration_ms' => 'integer',
        'is_error'    => 'boolean',
        'recorded_at' => 'datetime',
    ];
}
