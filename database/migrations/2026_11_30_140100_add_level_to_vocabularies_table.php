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
        Schema::table('vocabularies', function (Blueprint $table) {
            // Tingkat JLPT kosakata ini, misalnya n5 atau n4.
            // Dipakai agar kuis dapat menyaring berdasarkan level
            // tanpa menggandakan datanya.
            $table->string('level', 4)
                ->nullable()
                ->after('meaning')
                ->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vocabularies', function (Blueprint $table) {
            $table->dropIndex(['level']);
            $table->dropColumn('level');
        });
    }
};
