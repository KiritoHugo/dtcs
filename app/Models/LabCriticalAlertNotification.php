<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabCriticalAlertNotification extends Model
{
    protected $fillable = [
        'lab_critical_alert_id',
        'action_type',
        'notified_recipient_id',
        'notified_recipient_name',
        'channel',
        'read_back_confirmed',
        'notes',
        'recorded_by',
        'recorded_at',
    ];

    protected $casts = [
        'read_back_confirmed' => 'boolean',
        'recorded_at'         => 'datetime',
    ];

    public function alert(): BelongsTo
    {
        return $this->belongsTo(LabCriticalAlert::class, 'lab_critical_alert_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'notified_recipient_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
