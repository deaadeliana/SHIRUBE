<?php

namespace App\Http\Controllers;

use App\Models\Kana;
use App\Models\Kanji;
use Illuminate\Http\Request;

/**
 * Latihan menulis: urutan coretan hiragana, katakana, dan kanji.
 *
 * Data coretannya berasal dari KanjiVG dan disiapkan lebih dulu
 * oleh perintah "coretan:impor" ke dalam public/coretan.
 */
class TulisController extends Controller
{
    public function index(Request $request)
    {
        $kelompok = $this->kelompokHuruf();

        $huruf = $request->query('huruf');

        // Huruf yang diminta harus benar-benar ada datanya
        $pilihan = $this->cari($kelompok, (string) $huruf)
            ?? $this->cari($kelompok, 'あ')
            ?? $kelompok->first()['huruf'][0] ?? null;

        abort_if($pilihan === null, 404);

        return view('tulis', [
            'kelompok' => $kelompok,
            'pilihan' => $pilihan,
        ]);
    }

    /**
     * Huruf dikelompokkan supaya pemilihnya tidak jadi satu
     * daftar panjang: kana per aksara, kanji per tingkat.
     */
    private function kelompokHuruf()
    {
        $kelompok = collect();

        foreach (Kana::SCRIPTS as $script => $nama) {

            // Kana gabungan (きゃ, しゅ, …) ditulis sebagai dua
            // huruf terpisah, jadi tidak punya urutan coretan
            // sendiri. Yang dilatih cukup huruf dasarnya.
            $daftar = Kana::script($script)
                ->whereIn('kelompok', ['gojuon', 'dakuten'])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (Kana $k) => [
                    'char' => $k->character,
                    'baca' => $k->romaji,
                ]);

            if ($daftar->isNotEmpty()) {
                $kelompok->push([
                    'kunci' => $script,
                    'nama' => $nama,
                    'huruf' => $daftar->all(),
                ]);
            }
        }

        foreach (Kanji::LEVELS as $level => $nama) {

            $daftar = Kanji::level($level)
                ->orderBy('sort_order')
                ->get()
                ->map(fn (Kanji $k) => [
                    'char' => $k->character,
                    'baca' => $k->meaning,
                ]);

            if ($daftar->isNotEmpty()) {
                $kelompok->push([
                    'kunci' => $level,
                    'nama' => 'Kanji ' . strtoupper($level),
                    'huruf' => $daftar->all(),
                ]);
            }
        }

        return $kelompok;
    }

    /**
     * Mencari satu huruf di seluruh kelompok.
     *
     * @return array{char: string, baca: ?string}|null
     */
    private function cari($kelompok, string $huruf): ?array
    {
        if ($huruf === '') {
            return null;
        }

        foreach ($kelompok as $grup) {
            foreach ($grup['huruf'] as $item) {
                if ($item['char'] === $huruf) {
                    return $item;
                }
            }
        }

        return null;
    }
}
