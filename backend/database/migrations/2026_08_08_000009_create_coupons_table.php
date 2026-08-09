<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * coupons — أكواد الخصم (Discount + AdminDiscounts + CheckoutForm.applyDiscount)
     * مرجع التصميم: DATABASE_DESIGN.md §2.2
     */
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->enum('type', ['percentage', 'fixed']);
            $table->decimal('value', 10, 2);                  // نسبة % أو مبلغ ثابت
            $table->date('expires_at')->nullable();
            $table->unsignedInteger('usage_limit')->nullable(); // NULL = غير محدود
            $table->unsignedInteger('used_count')->default(0);  // عداد بتحديث ذرّي
            $table->decimal('min_order', 10, 2)->nullable();
            $table->enum('applies_to', ['all', 'products', 'collections'])->default('all');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

        });

        // CHECK constraints (Laravel 12 Schema Builder لا يدعم check() — SQL خام)
        DB::statement('ALTER TABLE coupons ADD CONSTRAINT coupons_value_check CHECK (value > 0)');
        DB::statement('ALTER TABLE coupons ADD CONSTRAINT coupons_min_order_check CHECK (min_order IS NULL OR min_order >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
