<?php

namespace App\Http\Controllers;

use App\Models\Kanji;
use Illuminate\Http\Request;

class KanjiController extends Controller
{
    /**
     * Memastikan tingkat yang diminta memang tersedia.
     */
    private function pastikanLevel(string $level): string
    {
        abort_unless(array_key_exists($level, Kanji::LEVELS), 404);

        return $level;
    }

    /**
     * Jumlah kanji untuk tiap tingkat, dipakai pada tombol pilihan.
     */
    private function jumlahPerLevel()
    {
        return Kanji::selectRaw('level, COUNT(*) as jumlah')
            ->groupBy('level')
            ->pluck('jumlah', 'level');
    }

    /**
     * Daftar kanji satu tingkat, dikelompokkan per tema.
     */
    public function index(Request $request)
    {
        $level = $this->pastikanLevel($request->query('level', 'n5'));

        $kanjis = Kanji::level($level)
            ->orderBy('sort_order')
            ->get();

        return view('kanji.index', [
            'level' => $level,
            'levels' => Kanji::LEVELS,
            'jumlahPerLevel' => $this->jumlahPerLevel(),
            'kelompok' => $kanjis->groupBy('category'),
            'jumlah' => $kanjis->count(),
        ]);
    }

    /**
     * Mode belajar: kartu bolak-balik satu per satu.
     */
    public function study(Request $request)
    {
        $level = $this->pastikanLevel($request->query('level', 'n5'));

        $kategori = $request->query('kategori');

        $semua = Kanji::level($level)
            ->orderBy('sort_order')
            ->get();

        $kartu = $kategori !== null && $kategori !== ''
            ? $semua->where('category', $kategori)->values()
            : $semua;

        abort_if($kartu->isEmpty(), 404);

        return view('kanji.belajar', [
            'level' => $level,
            'levels' => Kanji::LEVELS,
            'kategori' => $kategori,
            'daftarKategori' => $semua->pluck('category')
                ->unique()
                ->values(),
            'kartu' => $kartu,
        ]);
    }
}
