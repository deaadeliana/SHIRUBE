<?php

namespace App\Http\Controllers;

use App\Models\Kana;
use Illuminate\Http\Request;

class KanaController extends Controller
{
    /**
     * Memastikan aksara yang diminta memang ada.
     */
    private function pastikanScript(string $script): string
    {
        abort_unless(array_key_exists($script, Kana::SCRIPTS), 404);

        return $script;
    }

    /**
     * Tabel kana, disusun per kelompok lalu per baris.
     */
    public function index(Request $request)
    {
        $script = $this->pastikanScript(
            $request->query('script', 'hiragana')
        );

        $daftar = Kana::script($script)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // Tiap kelompok berisi beberapa baris, tiap baris
        // berisi hurufnya sendiri: gojuon → baris "ka" → か き く け こ
        $kelompok = $daftar
            ->groupBy('kelompok')
            ->map(fn ($isi) => $isi->groupBy('baris'));

        return view('kana.index', [
            'script' => $script,
            'scripts' => Kana::SCRIPTS,
            'kelompok' => $kelompok,
            'namaKelompok' => Kana::KELOMPOK,
            'jumlah' => $daftar->count(),
            'jumlahPerScript' => Kana::selectRaw('script, COUNT(*) as jumlah')
                ->groupBy('script')
                ->pluck('jumlah', 'script'),
        ]);
    }

    /**
     * Mode belajar: kartu bolak-balik satu per satu.
     */
    public function study(Request $request)
    {
        $script = $this->pastikanScript(
            $request->query('script', 'hiragana')
        );

        // Nilai yang tidak dikenali diperlakukan seperti tanpa
        // saringan, bukan dibiarkan bocor ke tampilan.
        $pilihan = $request->query('kelompok');

        $pilihan = array_key_exists((string) $pilihan, Kana::KELOMPOK)
            ? $pilihan
            : null;

        $semua = Kana::script($script)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $kartu = $pilihan !== null
            ? $semua->where('kelompok', $pilihan)->values()
            : $semua;

        abort_if($kartu->isEmpty(), 404);

        return view('kana.belajar', [
            'script' => $script,
            'scripts' => Kana::SCRIPTS,
            'kelompok' => $pilihan,
            'namaKelompok' => Kana::KELOMPOK,
            'kartu' => $kartu,
        ]);
    }
}
