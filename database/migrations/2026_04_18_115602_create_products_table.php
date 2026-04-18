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
        Schema::create('products', function (Blueprint $table) {
           $table->id();
            $table->string('sku')->unique();           // внутрішній артикул
            $table->string('erp_id')->unique();        // ID з ERP
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('short_description')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(false);
            $table->bigInteger('erp_version')->default(0); // захист від out-of-order
            $table->jsonb('metadata')->nullable();     // бренд, атрибути, виміри
            $table->timestamps();

            $table->index('is_active');
            $table->index('erp_version');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
