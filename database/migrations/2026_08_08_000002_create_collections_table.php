<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * collections — المجموعات (Collection + toggleCollectionVisibility)
     * مرجع التصميم: DATABASE_DESIGN.md §2.2
     */
    public function up(): void
    {
        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->enum('type', ['core', 'seasonal', 'festival']);
            $table->text('description')->nullable();
            $table->string('image', 500)->nullable();
            $table->string('accent', 20)->nullable();          // لون مميز (#C9184A...)
            $table->boolean('is_visible')->default(true);
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collections');
    }
};
