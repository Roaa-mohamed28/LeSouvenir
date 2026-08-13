<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * order_items — عناصر الطلب (Order.orderedItems)
     * مرجع التصميم: DATABASE_DESIGN.md §2.2
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name', 150);              // Snapshot
            $table->string('scent_name', 80)->nullable();     // Snapshot
            $table->decimal('unit_price', 10, 2);             // سعر وقت الشراء (Snapshot)
            $table->unsignedSmallInteger('quantity');
            $table->decimal('line_total', 10, 2);             // unit_price × quantity
            $table->string('image_path', 500)->nullable();    // Snapshot للفاتورة
        });

        // CHECK constraint (Laravel 12 Schema Builder لا يدعم check() — SQL خام)
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_quantity_check CHECK (quantity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
