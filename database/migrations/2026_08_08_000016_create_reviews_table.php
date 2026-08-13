<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * reviews — تقييمات العملاء (Review + addReview + updateReviewStatus)
     * مرجع التصميم: DATABASE_DESIGN.md §2.2
     */
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_name', 150);               // Snapshot وقت الكتابة
            $table->unsignedTinyInteger('rating');
            $table->text('body');
            $table->enum('status', ['pending', 'approved', 'hidden'])->default('pending');
            $table->timestamps();

            // تقييم واحد لكل مستخدم لكل منتج (يمنع الـspam بالتكرار)
            $table->unique(['user_id', 'product_id'], 'reviews_user_product_unique');
            // تقييمات المنتج المعتمدة فقط (صفحة المنتج)
            $table->index(['product_id', 'status'], 'reviews_product_status_index');
            // قائمة مراجعات الأدمن
            $table->index('status', 'reviews_status_index');
        });

        // CHECK constraint (Laravel 12 Schema Builder لا يدعم check() — SQL خام)
        DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_rating_check CHECK (rating BETWEEN 1 AND 5)');
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
