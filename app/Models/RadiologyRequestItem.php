<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable line-item price snapshot for a requested radiology procedure.
 */
class RadiologyRequestItem extends Model
{
    protected $fillable = [
        'radiology_request_id',
        'catalog_service_id',
        'procedure_code_snapshot',
        'procedure_name_snapshot',
        'modality_snapshot',
        'quantity',
        'unit_price',
        'surcharge_type',
        'applied_surcharge',
        'subtotal',
        'pricing_snapshot_at',
    ];

    protected $casts = [
        'quantity'            => 'integer',
        'unit_price'          => 'decimal:2',
        'applied_surcharge'   => 'decimal:2',
        'subtotal'            => 'decimal:2',
        'pricing_snapshot_at' => 'datetime',
    ];

    public function radiologyRequest(): BelongsTo
    {
        return $this->belongsTo(RadiologyRequest::class);
    }

    public function catalogService(): BelongsTo
    {
        return $this->belongsTo(CatalogService::class, 'catalog_service_id');
    }
}
