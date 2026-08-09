<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * payments — سجلات الدفع (دورة حياة مستقلة عن حالة الطلب)
     * مرجع التصميم: DATABASE_DESIGN.md §2.2 — proof_path مسار في Storage خاص (ليس Base64)
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->enum('method', ['visa', 'instapay', 'vodafone']);
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['pending', 'awaiting_proof', 'verified', 'failed', 'refunded'])
                ->default('pending');
            $table->string('proof_path', 500)->nullable();     // مسار سكرين شوت في Storage خاص
            $table->string('reference', 100)->nullable()->unique();       // مرجع بوابة الدفع
            $table->string('idempotency_key', 100)->nullable()->unique(); // حماية Webhooks من المعالجة المزدوجة
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
