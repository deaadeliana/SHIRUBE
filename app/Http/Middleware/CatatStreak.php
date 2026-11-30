<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat hari-hari berturut-turut pengguna membuka SHIRUBE.
 *
 * Dihitung per tanggal, bukan per kunjungan: membuka sepuluh
 * halaman dalam sehari tetap dihitung satu hari.
 */
class CatatStreak
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Hanya permintaan tampilan halaman yang dihitung, supaya
        // pengambilan berkas dan pengiriman formulir tidak ikut.
        if ($user === null || ! $request->isMethod('GET')) {
            return $next($request);
        }

        $hariIni = now()->toDateString();
        $terakhir = $user->aktif_terakhir?->toDateString();

        if ($terakhir === $hariIni) {
            return $next($request);
        }

        $user->streak_hari = $terakhir === now()->subDay()->toDateString()
            ? $user->streak_hari + 1
            : 1;

        $user->streak_terpanjang = max(
            $user->streak_terpanjang,
            $user->streak_hari
        );

        $user->aktif_terakhir = $hariIni;

        $user->save();

        return $next($request);
    }
}
