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
        Schema::create('library_books', function (Blueprint $table) {
            $table->id();

            $table->string('title');
            $table->string('author')->nullable();
            $table->text('description')->nullable();

            // tata-bahasa, kanji, kosakata, latihan, lainnya
            $table->string('category', 24)->index();

            // Tingkat JLPT bila ada, misalnya n5
            $table->string('level', 4)->nullable()->index();

            // Berkas disimpan di luar folder publik dan dialirkan
            // lewat controller, supaya aksesnya bisa dikendalikan.
            $table->string('file_path');
            $table->string('file_name');
            $table->unsignedBigInteger('file_size');
            $table->string('file_mime', 100);

            $table->string('cover_path')->nullable();

            $table->boolean('is_published')->default(false);

            $table->unsignedInteger('opens')->default(0);

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('library_books');
    }
};
