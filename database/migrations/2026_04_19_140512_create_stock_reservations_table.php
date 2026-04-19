<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();

            $table->integer('qty');

            // active | released | confirmed
            $table->string('status', 16)->default('active');

            // TTL для неоплаченных. null = бесконечная (paid).
            $table->timestamp('expires_at')->nullable();

            $table->timestamp('released_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();

            $table->timestamps();

            // Самый частый запрос — "найди все протухшие active-брони"
            // partial index: индексируем только релевантные записи
            $table->index(['status', 'expires_at']);
        });

        DB::statement('ALTER TABLE stock_reservations ADD CONSTRAINT qty_positive CHECK (qty > 0)');

        // Частичный индекс — только активные брони с TTL.
        // Cleanup job бегает по нему за миллисекунды.
        DB::statement("
            CREATE INDEX stock_reservations_active_expiring_idx
            ON stock_reservations (expires_at)
            WHERE status = 'active' AND expires_at IS NOT NULL
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reservations');
    }
};