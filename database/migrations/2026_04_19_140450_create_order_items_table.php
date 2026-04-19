<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();

            // Снапшоты — "замороженные" на момент создания
            $table->string('sku_snapshot');
            $table->string('name_snapshot');
            $table->decimal('price_snapshot', 14, 4);     // цена за единицу

            $table->integer('qty');
            $table->decimal('discount', 14, 4)->default(0);
            $table->decimal('line_total', 14, 4);          // (price - discount) * qty

            // Ссылка на активный резерв (может быть null, если бронь сняли)
            $table->foreignId('reservation_id')->nullable()
                ->constrained('stock_reservations')->nullOnDelete();

            // Статус позиции в ERP: pending, confirmed, cancelled, shipped
            $table->string('erp_status', 32)->default('pending');

            $table->timestamps();

            $table->index('order_id');
        });

        DB::statement('ALTER TABLE order_items ADD CONSTRAINT qty_positive CHECK (qty > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};