<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();                 // публичный ID

            // Внешние системы
            $table->string('erp_id')->nullable()->unique(); // ID в ERP
            $table->string('crm_id')->nullable()->unique(); // ID в CRM

            // Связь с аккаунтом (nullable — гости без регистрации)
            $table->foreignId('user_id')->nullable()->unique()
                ->constrained('users')->nullOnDelete();

            // Основные данные
            $table->string('email');
            $table->string('phone', 32);
            $table->string('first_name');
            $table->string('last_name')->nullable();

            // B2B: если клиент — юрлицо
            $table->string('company_name')->nullable();
            $table->string('tax_id', 32)->nullable();       // ИНН/ЄДРПОУ

            // Тип клиента
            $table->string('type', 16)->default('individual'); // individual | business

            // Статус
            $table->boolean('is_active')->default(true);
            $table->boolean('is_verified')->default(false);    // подтверждён email/phone
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();

            // Настройки
            $table->string('language', 8)->default('uk');
            $table->char('currency', 3)->default('UAH');
            $table->boolean('accepts_marketing')->default(false); // согласие на рассылку

            // Версионирование для синков с ERP/CRM
            $table->bigInteger('version')->default(1);
            $table->bigInteger('erp_version')->default(0);
            $table->bigInteger('crm_version')->default(0);

            // Всё остальное — в json (атрибуты, UTM первого захода и т.д.)
            $table->jsonb('metadata')->nullable();

            $table->timestamp('last_order_at')->nullable();
            $table->timestamps();
            $table->softDeletes();  // soft delete обязательно — см. ниже

            // Индексы
            $table->index('email');
            $table->index('phone');
            $table->index(['is_active', 'created_at']);
        });

        // Email может быть не уникальным (гости могут создавать несколько заказов
        // с одним email, потом зарегистрироваться). Уникальность только среди
        // зарегистрированных + активных — через partial unique index.
        DB::statement("
            CREATE UNIQUE INDEX customers_email_user_unique_idx
            ON customers (email)
            WHERE user_id IS NOT NULL AND deleted_at IS NULL
        ");

        // email всегда lowercase — через CHECK
        DB::statement("
            ALTER TABLE customers 
            ADD CONSTRAINT email_lowercase CHECK (email = lower(email))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};