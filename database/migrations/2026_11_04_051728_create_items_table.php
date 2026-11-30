<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name_uz');
            $table->string('name_ru');
            $table->string('full_name')->nullable();
            $table->decimal('retail_price', 12, 2)->nullable();
            $table->string('image_path')->nullable();
            $table->string('unit', 10)->default('pcs');
            $table->unsignedInteger('step')->default(1);
            $table->string('category')->nullable()->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
