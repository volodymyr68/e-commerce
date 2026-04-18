<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();

            // erp_sync | reserve | release | confirm | manual | adjustment
            $table->string('type', 32);

            // зміна, яку зробив цей запис. Може впливати на on_hand ABO reserved.
            $table->integer('qty_delta');

            // знімок станів до/після — безцінно при розборі інцидентів
            $table->integer('on_hand_before');
            $table->integer('on_hand_after');
            $table->integer('reserved_before');
            $table->integer('reserved_after');

            // polymorphic посилання на джерело руху
            $table->string('source_type', 64)->nullable();  // 'order','erp_msg'
            $table->string('source_id', 64)->nullable();

            $table->text('reason')->nullable();
            $table->unsignedBigInteger('user_id')->nullable(); // хто, якщо вручну

            // append-only, updated_at не потрібен
            $table->timestamp('created_at')->useCurrent();

            $table->index(['product_id', 'created_at']);
            $table->index(['warehouse_id', 'created_at']);
            $table->index(['source_type', 'source_id']);
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
