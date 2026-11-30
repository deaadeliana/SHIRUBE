<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Collation bawaan MySQL (utf8mb4_unicode_ci) menganggap
        // か dan が kata sama, sehingga indeks unik di bawah akan
        // menolak separuh daftar kana. Perbandingan biner membuat
        // tiap kana dihitung berbeda.
        $biner = DB::connection()->getDriverName() === 'mysql';

        Schema::create('kanas', function (Blueprint $table) use ($biner) {
            $table->id();

            $kolom = $table->string('character', 8);

            if ($biner) {
                $kolom->collation('utf8mb4_bin');
            }

            $table->string('romaji', 8);

            // hiragana atau katakana
            $table->string('script', 10)->index();

            // gojuon, dakuten, youon
            $table->string('kelompok', 16)->index();

            // Baris a, ka, sa, ... untuk pengelompokan tampilan
            $table->string('baris', 8);

            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->unique(['script', 'character']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kanas');
    }
};
