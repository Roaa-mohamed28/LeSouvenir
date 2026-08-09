<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * products — المنتجات (Product في types/index.ts)
     * مرجع التصميم: DATABASE_DESIGN.md §2.2
     * ملاحظة: ما حُذف من النموذج الحالي — rating/reviews (تُحسب)، inStock (يُستنتج من
     * stock_quantity)، collections/availableScents (Pivots)، badge (لا عمود له — قرار معلّق).
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->string('subtitle', 150)->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('original_price', 10, 2)->nullable();
            $table->decimal('discount_percent', 5, 2)->nullable();
            $table->string('image', 500)->nullable();          // الصورة الأساسية (المسار)
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('stock_quantity')->nullable(); // NULL = غير متتبع المخزون
            $table->string('burn_time', 80)->nullable();
            $table->text('ingredients')->nullable();
            $table->text('how_to_use')->nullable();
            $table->text('safety')->nullable();
            $table->json('notes')->nullable();                // {top,heart,base} — عرض فقط
            $table->softDeletes();
            $table->timestamps();

            // Composite index: تصفية المتجر بالفئة مع فرز بالسعر (useFilteredProducts)
            $table->index(['category_id', 'price'], 'products_category_price_index');
        });

        // CHECK constraints (Laravel 12 Schema Builder لا يدعم check() — SQL خام)
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_check CHECK (price >= 0)');
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_original_price_check CHECK (original_price IS NULL OR original_price >= price)');
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_discount_percent_check CHECK (discount_percent IS NULL OR discount_percent BETWEEN 0 AND 100)');
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
