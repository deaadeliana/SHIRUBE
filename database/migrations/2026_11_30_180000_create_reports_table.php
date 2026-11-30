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
        Schema::create('reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // materi, kuis, kanji, atau lainnya
            $table->string('kategori', 16);

            // Halaman tempat masalahnya ditemukan
            $table->string('halaman')->nullable();

            $table->text('isi');

            // baru, diproses, atau selesai
            $table->string('status', 12)->default('baru');

            // Tanggapan dari pengelola
            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
