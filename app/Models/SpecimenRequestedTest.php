<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pivot/association model linking a LabSpecimen to a LabRequestItem (requested test).
 * Supports both shared specimens (one specimen -> multiple compatible tests) and
 * recollection history (one test -> multiple historical specimens, strictly ONE current active).
 */
class SpecimenRequestedTest extends Model
{
    protected $table = 'specimen_requested_test';

    protected $fillable = [
        'specimen_id',
        'requested_test_id',
        'is_current',
        'active_flag',
        'assigned_at',
        'assigned_by',
        'replaced_at',
        'replacement_reason',
    ];

    protected $casts = [
        'is_current'  => 'boolean',
        'active_flag' => 'integer',
        'assigned_at' => 'datetime',
        'replaced_at' => 'datetime',
    ];

    public function specimen(): BelongsTo
    {
        return $this->belongsTo(LabSpecimen::class, 'specimen_id');
    }

    public function requestedTest(): BelongsTo
    {
        return $this->belongsTo(LabRequestItem::class, 'requested_test_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
