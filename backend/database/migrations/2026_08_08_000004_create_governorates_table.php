<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * governorates — المحافظات وتكلفة الشحن
     * مرجع التصميم: DATABASE_DESIGN.md §2.2 — كانت داخل settings.delivery.governorates
     */
    public function up(): void
    {
        Schema::create('governorates', function (Blueprint $table) {
            $table->id();
            $table->string('name_en', 100);
            $table->string('name_ar', 100);
            $table->decimal('shipping_cost', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
        });

        // CHECK constraint (Laravel 12 Schema Builder لا يدعم check() — SQL خام)
        DB::statement('ALTER TABLE governorates ADD CONSTRAINT governorates_shipping_cost_check CHECK (shipping_cost >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('governorates');
    }
};
