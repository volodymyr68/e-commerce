<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'warehouse_id', 'on_hand', 'reserved', 'erp_version'])]
/**
 * `available` заповнюється PostgreSQL-ом. Явно оберігаємо від запису.
 */
#[Guarded(['available'])]
class ProductStock extends Model
{
    protected $casts = [
        'on_hand'     => 'integer',
        'reserved'    => 'integer',
        'available'   => 'integer',   // generated column, лише читання
        'erp_version' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Єдиний правильний спосіб отримати stock для зміни.
     * Використовувати ВИКЛЮЧНО всередині DB::transaction().
     */
    public static function lockRow(int $productId, int $warehouseId): self
    {
        return static::query()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function availableForSale(): int
    {
        return max(0, (int) $this->available);
    }
}