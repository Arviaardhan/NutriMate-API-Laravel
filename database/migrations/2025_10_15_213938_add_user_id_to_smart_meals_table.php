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
        Schema::table('smart_meals', function (Blueprint $table) {
            if (!Schema::hasColumn('smart_meals', 'user_id')) {
                $table->foreignId('user_id')
                      ->constrained() // otomatis ke tabel "users" dan kolom "id"
                      ->onDelete('cascade');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('smart_meals', function (Blueprint $table) {
            // Drop foreign key dan kolom jika rollback
            if (Schema::hasColumn('smart_meals', 'user_id')) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            }
        });
    }
};
