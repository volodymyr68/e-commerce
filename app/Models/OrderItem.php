<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id', 'product_id',
    'sku_snapshot', 'name_snapshot', 'price_snapshot',
    'qty', 'discount', 'line_total',
    'reservation_id', 'erp_status',
])]
class OrderItem extends Model
{
    protected $casts = [
        'price_snapshot' => 'decimal:4',
        'discount'       => 'decimal:4',
        'line_total'     => 'decimal:4',
        'qty'            => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(StockReservation::class);
    }

    /**
     * Пересчёт итогов позиции (на случай изменения CRM).
     */
    public function recalculateLineTotal(): void
    {
        $this->line_total = bcmul(
            bcsub((string) $this->price_snapshot, (string) $this->discount, 4),
            (string) $this->qty,
            4
        );
    }
}