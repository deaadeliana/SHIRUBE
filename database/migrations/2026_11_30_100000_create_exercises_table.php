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
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();

            $table->foreignId('lesson_id')
                ->constrained('lessons')
                ->restrictOnDelete();

            // multiple_choice atau short_answer
            $table->string('type')
                ->default('multiple_choice');

            $table->text('question');

            // Daftar pilihan jawaban untuk soal pilihan ganda
            $table->json('options')->nullable();

            // Kunci jawaban pilihan ganda (indeks mulai dari 0)
            $table->unsignedTinyInteger('answer_index')
                ->nullable();

            // Kunci jawaban untuk soal isian singkat
            $table->string('answer_text')->nullable();

            $table->text('explanation')->nullable();

            $table->unsignedInteger('sort_order')
                ->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }
};
