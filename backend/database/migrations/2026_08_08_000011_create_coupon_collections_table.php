<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * coupon_collections — (Pivot) نطاق الكوبون على المجموعات (Discount.collectionIds)
     * مرجع التصميم: DATABASE_DESIGN.md §2.2
     */
    public function up(): void
    {
        Schema::create('coupon_collections', function (Blueprint $table) {
            $table->foreignId('coupon_id')->constrained('coupons')->cascadeOnDelete();
            $table->foreignId('collection_id')->constrained('collections')->cascadeOnDelete();

            $table->primary(['coupon_id', 'collection_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_collections');
    }
};
