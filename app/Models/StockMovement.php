<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'warehouse_id', 'type',
            'qty_delta', 'on_hand_before', 'on_hand_after',
            'reserved_before', 'reserved_after', 'source_type',
            'source_id', 'reason', 'user_id', 'created_at'])]
class StockMovement extends Model
{
    public const TYPE_ERP_SYNC   = 'erp_sync';
    public const TYPE_RESERVE    = 'reserve';
    public const TYPE_RELEASE    = 'release';
    public const TYPE_CONFIRM    = 'confirm';
    public const TYPE_MANUAL     = 'manual';
    public const TYPE_ADJUSTMENT = 'adjustment';

    public $timestamps = false;   // append-only, лише created_at

    protected $casts = [
        'qty_delta'       => 'integer',
        'on_hand_before'  => 'integer',
        'on_hand_after'   => 'integer',
        'reserved_before' => 'integer',
        'reserved_after'  => 'integer',
        'created_at'      => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}