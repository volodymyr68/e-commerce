<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id', 'product_id', 'warehouse_id',
    'qty', 'status',
    'expires_at', 'released_at', 'confirmed_at',
])]
class StockReservation extends Model
{
    protected $casts = [
        'status'       => ReservationStatus::class,
        'qty'          => 'integer',
        'expires_at'   => 'datetime',
        'released_at'  => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    // Scopes

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', ReservationStatus::Active->value);
    }

    /**
     * Протухшие брони — для cleanup job.
     * Использует partial index из миграции.
     */
    public function scopeExpired(Builder $q): Builder
    {
        return $q->where('status', ReservationStatus::Active->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now());
    }

    public function isActive(): bool
    {
        return $this->status === ReservationStatus::Active;
    }
}