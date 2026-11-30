<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            // Hari berturut-turut membuka SHIRUBE
            $table->unsignedInteger('streak_hari')->default(0);

            $table->unsignedInteger('streak_terpanjang')->default(0);

            // Tanggal saja: jamnya tidak dipakai menghitung streak
            $table->date('aktif_terakhir')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'streak_hari',
                'streak_terpanjang',
                'aktif_terakhir',
            ]);
        });
    }
};
