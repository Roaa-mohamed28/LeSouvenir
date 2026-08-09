<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * product_collection — (Pivot) المنتجات في المجموعات (Product.collections)
     * مرجع التصميم: DATABASE_DESIGN.md §2.2
     */
    public function up(): void
    {
        Schema::create('product_collection', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('collection_id')->constrained('collections')->cascadeOnDelete();
            $table->unsignedSmallInteger('display_order')->default(0);

            $table->primary(['product_id', 'collection_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_collection');
    }
};
