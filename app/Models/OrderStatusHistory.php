<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'from_status', 'to_status',
    'source', 'actor_id', 'actor_type',
    'reason', 'metadata', 'created_at',
])]
class OrderStatusHistory extends Model
{
    public const SOURCE_SITE             = 'site';
    public const SOURCE_CRM              = 'crm';
    public const SOURCE_ERP              = 'erp';
    public const SOURCE_SYSTEM           = 'system';
    public const SOURCE_PAYMENT_CALLBACK = 'payment_callback';
    public const SOURCE_ADMIN            = 'admin';

    public $timestamps = false;     // только created_at

    protected $casts = [
        'from_status' => OrderStatus::class,
        'to_status'   => OrderStatus::class,
        'metadata'    => 'array',
        'created_at'  => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}