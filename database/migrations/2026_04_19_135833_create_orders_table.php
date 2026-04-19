<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();           // публичный ID
            $table->string('number')->unique();       // человекочитаемый: ORD-2026-00001

            // Внешние ID (заполняются после синхронизации)
            $table->string('erp_id')->nullable()->unique();
            $table->string('crm_id')->nullable()->unique();

            // Статус — enum на уровне приложения, string в БД
            $table->string('status', 32)->default('pending_payment');

            // Клиент. Снапшоты контактов — намеренно дублируем из профиля,
            // чтобы заказ оставался историческим документом.
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_email');
            $table->string('customer_phone', 32);
            $table->string('customer_name');

            // Адрес доставки — отдельный jsonb, чтобы не плодить колонки
            $table->jsonb('shipping_address')->nullable();
            $table->string('shipping_method', 64)->nullable();
            $table->decimal('shipping_cost', 14, 4)->default(0);

            // Финансы
            $table->decimal('subtotal', 14, 4);       // сумма позиций
            $table->decimal('discount_total', 14, 4)->default(0);
            $table->decimal('total', 14, 4);          // итого к оплате
            $table->char('currency', 3)->default('UAH');

            // Версионирование
            $table->bigInteger('version')->default(1);     // optimistic lock
            $table->bigInteger('erp_version')->default(0); // out-of-order защита
            $table->bigInteger('crm_version')->default(0);

            // Был ли конфликт цен при оформлении (для аналитики)
            $table->boolean('had_price_conflict')->default(false);

            // Метаданные: IP, user-agent, промокод, utm — всё, что не ломает модель
            $table->jsonb('metadata')->nullable();

            // Идемпотентность: клиент шлёт этот ключ при создании заказа,
            // чтобы двойной клик не создал два заказа
            $table->string('idempotency_key', 64)->nullable()->unique();

            $table->timestamp('placed_at')->nullable();   // когда перешёл в paid
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['customer_id', 'created_at']);
            $table->index('created_at');
        });

        // Защита от некорректных сумм
        DB::statement('ALTER TABLE orders ADD CONSTRAINT total_non_negative CHECK (total >= 0)');
        DB::statement('ALTER TABLE orders ADD CONSTRAINT subtotal_non_negative CHECK (subtotal >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};