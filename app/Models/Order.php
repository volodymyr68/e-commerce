<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'uuid', 'number',
    'erp_id', 'crm_id',
    'status',
    'customer_id', 'customer_email', 'customer_phone', 'customer_name',
    'shipping_address', 'shipping_method', 'shipping_cost',
    'subtotal', 'discount_total', 'total', 'currency',
    'version', 'erp_version', 'crm_version',
    'had_price_conflict', 'metadata', 'idempotency_key',
    'placed_at', 'cancelled_at',
])]
class Order extends Model
{
    protected $casts = [
        'status'              => OrderStatus::class,
        'shipping_address'    => 'array',
        'metadata'            => 'array',
        'shipping_cost'       => 'decimal:4',
        'subtotal'            => 'decimal:4',
        'discount_total'      => 'decimal:4',
        'total'               => 'decimal:4',
        'version'             => 'integer',
        'erp_version'         => 'integer',
        'crm_version'         => 'integer',
        'had_price_conflict'  => 'boolean',
        'placed_at'           => 'datetime',
        'cancelled_at'        => 'datetime',
    ];

    // Публичный ключ — UUID в URL, а не id
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // Relations

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(StockReservation::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    // Блокировка для обновления. Только в DB::transaction().
    public static function lockById(int $id): self
    {
        return static::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    // Scopes

    public function scopeInStatus(Builder $q, OrderStatus ...$statuses): Builder
    {
        return $q->whereIn('status', array_map(fn ($s) => $s->value, $statuses));
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNotIn('status', [
            OrderStatus::Cancelled->value,
            OrderStatus::Refunded->value,
            OrderStatus::Delivered->value,
        ]);
    }

    // Business methods

    public function canTransitionTo(OrderStatus $target): bool
    {
        return $this->status->canTransitionTo($target);
    }

    public function hasActiveReservations(): bool
    {
        return $this->reservations()
            ->where('status', ReservationStatus::Active->value)
            ->exists();
    }
}