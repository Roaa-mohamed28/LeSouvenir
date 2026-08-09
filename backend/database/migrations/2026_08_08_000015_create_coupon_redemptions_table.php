<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * coupon_redemptions — سجل استهلاك الكوبونات
     * مرجع التصميم: DATABASE_DESIGN.md §2.2
     * order_id UNIQUE = كوبون واحد لكل طلب (منع المعالجة المزدوجة).
     * UNIQUE(coupon_id, user_id) = مرة واحدة لكل مستخدم (مُوصى به؛ الضيوف غير مشمولين لأن
     * MySQL يسمح بتكرار NULL في القيد الفريد).
     */
    public function up(): void
    {
        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained('coupons')->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount_applied', 10, 2);         // المبلغ الفعلي المخفَّض
            $table->timestamp('used_at')->useCurrent();

            $table->unique(['coupon_id', 'user_id'], 'coupon_redemptions_coupon_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_redemptions');
    }
};
