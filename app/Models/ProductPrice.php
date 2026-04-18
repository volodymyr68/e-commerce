<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'price', 'special_price', 'special_price_from', 'special_price_to', 'currency', 'erp_version'])]
class ProductPrice extends Model
{
    protected $casts = [
        'price'              => 'decimal:4',
        'special_price'      => 'decimal:4',
        'special_price_from' => 'datetime',
        'special_price_to'   => 'datetime',
        'erp_version'        => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function isSpecialActive(): bool
    {
        if ($this->special_price === null) {
            return false;
        }
        $now = now();
        if ($this->special_price_from && $now->lt($this->special_price_from)) {
            return false;
        }
        if ($this->special_price_to && $now->gt($this->special_price_to)) {
            return false;
        }
        return true;
    }

    public function effectivePrice(): string
    {
        return $this->isSpecialActive()
            ? (string) $this->special_price
            : (string) $this->price;
    }
}