<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * settings — إعدادات المتجر Key-Value (StoreSettings)
     * مرجع التصميم: DATABASE_DESIGN.md §2.2
     * مفاتيح: contact, payment, homepage, policies, delivery (governorates خرجت لجدول مستقل)
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 50)->primary();
            $table->json('value');
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
