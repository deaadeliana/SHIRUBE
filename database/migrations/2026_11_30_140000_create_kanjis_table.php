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
        Schema::create('kanjis', function (Blueprint $table) {
            $table->id();

            // Huruf kanjinya sendiri, selalu satu karakter
            $table->string('character', 8)->unique();

            // Cara baca on (serapan Tionghoa) dan kun (asli Jepang)
            $table->string('onyomi')->nullable();
            $table->string('kunyomi')->nullable();

            $table->string('meaning');

            // Tingkat JLPT: n5, n4, dan seterusnya
            $table->string('level', 4)->index();

            // Contoh kata yang memakai kanji ini
            $table->string('example')->nullable();
            $table->string('example_reading')->nullable();
            $table->string('example_meaning')->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kanjis');
    }
};
