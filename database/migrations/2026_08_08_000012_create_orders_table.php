<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * orders — الطلبات (Order + placeOrder + CheckoutForm.handleSubmit)
     * مرجع التصميم: DATABASE_DESIGN.md §2.2
     * Snapshots: customer_* / governorate_name / city / district / street_address /
     * المجاميع — تُكتب مرة واحدة داخل معاملة الإنشاء ولا تُحدَّث أبدًا.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 20)->unique();      // متسلسل فريد — حل مشكلة الرقم العشوائي
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending', 'preparing', 'shipped', 'delivered', 'cancelled'])
                ->default('pending');
            $table->enum('payment_method', ['visa', 'instapay', 'vodafone'])->nullable();
            $table->enum('payment_status', ['pending', 'awaiting_proof', 'verified', 'failed', 'refunded'])
                ->default('pending');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('shipping_cost', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();

            // Snapshots (غير قابلة للتعديل)
            $table->string('customer_name', 150);
            $table->string('customer_email', 255)->nullable();
            $table->string('customer_phone', 20)->nullable();
            $table->string('customer_secondary_phone', 20)->nullable();
            $table->string('governorate_name', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('street_address', 255)->nullable();
            $table->text('notes')->nullable();                // تعليمات التوصيل
            $table->timestamp('placed_at')->useCurrent();
            $table->timestamps();

            // Composite: قائمة طلبات الأدمن حسب الحالة مع ترتيب زمني
            $table->index(['status', 'placed_at'], 'orders_status_placed_index');
        });

        // CHECK constraint (Laravel 12 Schema Builder لا يدعم check() — SQL خام)
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_total_check CHECK (total >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
