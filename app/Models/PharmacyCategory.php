<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class PharmacyCategory extends Model
{
    protected $table = 'pharmacy_categories';

    protected $fillable = [
        'name',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleting(function (PharmacyCategory $category): void {
            if ($category->isAssignedToProducts()) {
                throw new LogicException("Category [{$category->name}] is assigned to existing pharmacy products and cannot be deleted. Deactivate it instead.");
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignedProductsCount(): int
    {
        return PharmacyProduct::whereRaw('LOWER(category) = ?', [strtolower(trim($this->name))])->count();
    }

    public function isAssignedToProducts(): bool
    {
        return $this->assignedProductsCount() > 0;
    }
}
