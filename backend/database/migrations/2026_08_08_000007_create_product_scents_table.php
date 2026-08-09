<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * product_scents — (Pivot) العطور المتاحة لكل منتج (Product.availableScents)
     * مرجع التصميم: DATABASE_DESIGN.md §2.2
     */
    public function up(): void
    {
        Schema::create('product_scents', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('scent_id')->constrained('scents')->cascadeOnDelete();
            $table->decimal('price_adjustment', 10, 2)->nullable();
            $table->boolean('is_available')->default(true);
            $table->string('image', 500)->nullable();
            $table->unsignedSmallInteger('display_order')->default(0);

            $table->primary(['product_id', 'scent_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_scents');
    }
};
