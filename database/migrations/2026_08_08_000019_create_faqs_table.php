<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * faqs — الأسئلة الشائعة (FAQItem + AdminFaqs + moveFaq)
     * مرجع التصميم: DATABASE_DESIGN.md §2.2
     */
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('title_en', 150);
            $table->string('title_ar', 150);
            $table->json('steps_en');                          // قائمة نصوص (عرض فقط)
            $table->json('steps_ar');
            $table->enum('icon', ['flame', 'sparkles', 'help'])->nullable();
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};
