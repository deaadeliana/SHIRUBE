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
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // kosakata, kanji, atau pola
            $table->string('jenis', 16);

            // Arah soal, misalnya jp_id atau id_jp
            $table->string('arah', 16);

            // Keterangan sumber soal yang dipilih pengguna,
            // misalnya "Minna no Nihongo I - Bab 1 sampai 5"
            $table->string('sumber');

            $table->unsignedInteger('total');
            $table->unsignedInteger('benar');
            $table->unsignedTinyInteger('nilai');

            // Rentetan jawaban benar terpanjang dalam satu sesi
            $table->unsignedInteger('rentetan')->default(0);

            $table->timestamps();

            $table->index(['user_id', 'jenis']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};
