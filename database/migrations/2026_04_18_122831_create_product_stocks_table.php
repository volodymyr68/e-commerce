<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->integer('on_hand')->default(0);    // фізичний залишок з ERP
            $table->integer('reserved')->default(0);   // сума активних резервів
            $table->bigInteger('erp_version')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'warehouse_id']);
        });

        // Generated column: доступна к-сть. PG рахує її сам, вона read-only.
        DB::statement('
            ALTER TABLE product_stocks
            ADD COLUMN available INTEGER
            GENERATED ALWAYS AS (on_hand - reserved) STORED
        ');

        // Invariants на рівні БД — захист від багів у коді.
        DB::statement('
            ALTER TABLE product_stocks
            ADD CONSTRAINT on_hand_non_negative CHECK (on_hand >= 0)
        ');
        DB::statement('
            ALTER TABLE product_stocks
            ADD CONSTRAINT reserved_non_negative CHECK (reserved >= 0)
        ');

        // Індекс по available — для швидкої фільтрації "в наявності"
        // (partial index — індексуємо лише позитивні значення).
        DB::statement('
            CREATE INDEX product_stocks_available_idx
            ON product_stocks (available)
            WHERE available > 0
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_stocks');
    }
};
