<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabCriticalAlert extends Model
{
    public const LEVEL_CRITICAL_HIGH = 'Critical High';
    public const LEVEL_CRITICAL_LOW  = 'Critical Low';

    public const VERIF_PENDING  = 'Pending';
    public const VERIF_VERIFIED = 'Verified';

    public const NOTIF_PENDING      = 'Pending';
    public const NOTIF_NOTIFIED     = 'Notified';
    public const NOTIF_ACKNOWLEDGED = 'Acknowledged';

    protected $fillable = [
        'alert_no',
        'lab_result_id',
        'lab_request_id',
        'lab_test_id',
        'patient_id',
        'result_value',
        'unit',
        'critical_threshold',
        'alert_level',
        'verification_status',
        'verified_by',
        'verified_at',
        'notification_status',
        'notified_by',
        'notified_at',
        'acknowledged_by',
        'acknowledged_at',
        'detected_at',
    ];

    protected $casts = [
        'verified_at'     => 'datetime',
        'notified_at'     => 'datetime',
        'acknowledged_at' => 'datetime',
        'detected_at'     => 'datetime',
    ];

    public static function generateAlertNo(): string
    {
        $year   = date('Y');
        $prefix = "CRIT-{$year}-";
        $latest = static::where('alert_no', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('alert_no');

        $next = 1;
        if ($latest && preg_match('/(\d+)$/', $latest, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            $exists = static::where('alert_no', $candidate)->exists();
            $next++;
        } while ($exists);

        return $candidate;
    }

    public function labResult(): BelongsTo
    {
        return $this->belongsTo(LabResult::class);
    }

    public function labRequest(): BelongsTo
    {
        return $this->belongsTo(LabRequest::class);
    }

    public function labTest(): BelongsTo
    {
        return $this->belongsTo(LabTest::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function notifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'notified_by');
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(LabCriticalAlertNotification::class)->orderByDesc('recorded_at')->orderByDesc('id');
    }

    public function getVerificationBadgeClassAttribute(): string
    {
        return $this->verification_status === self::VERIF_VERIFIED ? 'bg-success' : 'bg-warning text-dark';
    }

    public function getNotificationBadgeClassAttribute(): string
    {
        return match ($this->notification_status) {
            self::NOTIF_ACKNOWLEDGED => 'bg-success',
            self::NOTIF_NOTIFIED     => 'bg-info text-dark',
            default                  => 'bg-danger',
        };
    }
}
