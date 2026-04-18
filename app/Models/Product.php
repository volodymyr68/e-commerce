<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['sku', 'erp_id', 'name', 'slug', 'short_description', 'description', 'is_active', 'erp_version', 'metadata'])]
class Product extends Model
{

    protected $casts = [
        'is_active'   => 'boolean',
        'erp_version' => 'integer',
        'metadata'    => 'array',
    ];

    public function price(): HasOne
    {
        return $this->hasOne(ProductPrice::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(ProductStock::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Сумарно доступна к-сть по всіх активних складах.
     * Від'ємні значення (overselling з боку ERP) обрізаються до 0.
     */
    public function totalAvailable(): int
    {
        $sum = (int) $this->stocks()
            ->whereHas('warehouse', fn ($q) => $q->where('is_active', true))
            ->sum('available');

        return max(0, $sum);
    }

    public function isInStock(): bool
    {
        return $this->totalAvailable() > 0;
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }
}