<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('order_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            $table->string('from_status', 32)->nullable();  // null = создание
            $table->string('to_status', 32);

            // site | crm | erp | system | payment_callback | admin
            $table->string('source', 32);

            $table->unsignedBigInteger('actor_id')->nullable();   // user_id / manager_id
            $table->string('actor_type', 32)->nullable();         // 'customer' | 'manager'

            $table->text('reason')->nullable();
            $table->jsonb('metadata')->nullable();

            // Append-only — только created_at
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_history');
    }
};