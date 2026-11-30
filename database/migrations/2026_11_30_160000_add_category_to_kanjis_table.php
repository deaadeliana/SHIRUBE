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
        Schema::table('kanjis', function (Blueprint $table) {
            // Kelompok tema, misalnya "Angka dan Bilangan".
            // Dipakai untuk mengelompokkan daftar kanji dan
            // menyaring kartu belajar.
            $table->string('category')
                ->nullable()
                ->after('level')
                ->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kanjis', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });
    }
};
