<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PharmacyInventoryCount extends Model
{
    protected $table = 'pharmacy_inventory_counts';

    public const STATUS_DRAFT        = 'Draft';
    public const STATUS_IN_PROGRESS  = 'In Progress';
    public const STATUS_SUBMITTED    = 'Submitted';
    public const STATUS_UNDER_REVIEW = 'Under Review';
    public const STATUS_APPROVED     = 'Approved';
    public const STATUS_COMPLETED    = 'Completed';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_IN_PROGRESS,
        self::STATUS_SUBMITTED,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_APPROVED,
        self::STATUS_COMPLETED,
    ];

    protected $fillable = [
        'count_no',
        'title',
        'category_scope',
        'count_date',
        'status',
        'counted_by',
        'counted_at',
        'submitted_by',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'approved_by',
        'approved_at',
        'completed_at',
        'remarks',
        'review_notes',
    ];

    protected $casts = [
        'count_date'   => 'date',
        'counted_at'   => 'datetime',
        'submitted_at' => 'datetime',
        'reviewed_at'  => 'datetime',
        'approved_at'  => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PharmacyInventoryCountItem::class, 'pharmacy_inventory_count_id');
    }

    public function countedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    public function submittedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getDiscrepancyCountAttribute(): int
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return $items->filter(fn (PharmacyInventoryCountItem $i) => $i->variance !== null && (int) $i->variance !== 0)->count();
    }
}
