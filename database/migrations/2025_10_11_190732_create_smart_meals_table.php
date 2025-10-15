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
        Schema::create('smart_meals', function (Blueprint $table) {
            $table->id();
            $table->string('recipe_name');
            $table->json('main_ingredients');
            $table->json('additional_ingredients')->nullable();
            $table->json('instructions');
            $table->json('nutrition');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('smart_meals');
    }
};
