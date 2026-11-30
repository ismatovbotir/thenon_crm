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
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('code')->nullable()->unique();
            $table->string('name')->unique();
            $table->string('full_name')->nullable();
            $table->string('inn', 20)->nullable();
            $table->string('contact')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedTinyInteger('order_days_ahead')->default(7);
            $table->boolean('next_day_enabled')->default(true);
            $table->string('next_day_from', 5)->default('21:00');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
