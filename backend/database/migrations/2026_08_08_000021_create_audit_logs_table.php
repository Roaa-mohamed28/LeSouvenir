<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * audit_logs — سجل التدقيق (يُكتب داخل نفس معاملة العملية الحساسة)
     * مرجع التصميم: DATABASE_DESIGN.md §2.2 و §10
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('actor_role', ['admin', 'customer', 'system'])->default('system');
            $table->string('action', 50);                     // order.status_changed, product.price_updated ...
            $table->string('entity_type', 50);               // order, product, coupon, settings ...
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('before_data')->nullable();          // لقطة الحالة قبل
            $table->json('after_data')->nullable();           // لقطة الحالة بعد
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entity_type', 'entity_id'], 'audit_logs_entity_index');
            $table->index('created_at', 'audit_logs_created_at_index');
            $table->index('action', 'audit_logs_action_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
