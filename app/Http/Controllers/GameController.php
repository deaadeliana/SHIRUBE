<?php

namespace App\Http\Controllers;

use App\Data\GambarKata;
use App\Models\Kana;
use App\Models\Kanji;
use App\Models\Vocabulary;
use Illuminate\Http\Request;

/**
 * Permainan mencocokkan kartu.
 *
 * Tetap belajar: tiap pasangan adalah huruf atau kata beserta
 * bacaan atau artinya, diambil dari data yang sama dengan kuis.
 */
class GameController extends Controller
{
    /**
     * Pilihan bahan permainan.
     */
    private const MODE = [
        'hiragana' => [
            'nama' => 'Hiragana',
            'lambang' => 'あ',
            'keterangan' => 'Cocokkan huruf dengan cara bacanya',
        ],
        'katakana' => [
            'nama' => 'Katakana',
            'lambang' => 'ア',
            'keterangan' => 'Cocokkan huruf dengan cara bacanya',
        ],
        'kanji-n5' => [
            'nama' => 'Kanji N5',
            'lambang' => '漢',
            'keterangan' => 'Cocokkan kanji dengan artinya',
        ],
        'kanji-n4' => [
            'nama' => 'Kanji N4',
            'lambang' => '字',
            'keterangan' => 'Cocokkan kanji dengan artinya',
        ],
        'kosakata-n5' => [
            'nama' => 'Kosakata N5',
            'lambang' => '語',
            'keterangan' => 'Cocokkan kata dengan artinya',
        ],
    ];

    /**
     * Banyaknya pasangan dalam satu papan.
     */
    private const PASANGAN = 8;

    /**
     * Dua jenis permainan yang tersedia.
     */
    public const JENIS = [
        'cocok' => [
            'nama' => 'Cocokkan Kartu',
            'lambang' => '🃏',
            'keterangan' => 'Balik kartu, cari pasangannya',
        ],
        'hujan' => [
            'nama' => 'Hujan Huruf',
            'lambang' => '☔',
            'keterangan' => 'Jawab sebelum hurufnya jatuh',
        ],
        'gambar' => [
            'nama' => 'Tebak Gambar',
            'lambang' => '🖼️',
            'keterangan' => 'Lihat gambarnya, pilih katanya',
        ],
    ];

    /**
     * Banyaknya butir yang disiapkan untuk permainan hujan.
     */
    private const BUTIR_HUJAN = 40;

    public function index(Request $request)
    {
        $jenis = array_key_exists((string) $request->query('jenis'), self::JENIS)
            ? $request->query('jenis')
            : 'cocok';

        // Tebak Gambar punya bahannya sendiri: kata yang
        // gambarnya jelas, bukan kana atau kanji lepas.
        if ($jenis === 'gambar') {
            return $this->tebakGambar($request);
        }

        $mode = array_key_exists((string) $request->query('mode'), self::MODE)
            ? $request->query('mode')
            : 'hiragana';

        $pasangan = $this->ambilPasangan(
            $mode,
            $jenis === 'hujan' ? self::BUTIR_HUJAN : self::PASANGAN
        );

        return view($jenis === 'hujan' ? 'game-hujan' : 'game', [
            'jenis' => $jenis,
            'daftarJenis' => self::JENIS,
            'mode' => $mode,
            'daftarMode' => self::MODE,
            'pasangan' => $pasangan,
            'cukup' => count($pasangan) >= ($jenis === 'hujan' ? 8 : 4),
        ]);
    }

    /**
     * Permainan menebak kata dari gambarnya.
     */
    private function tebakGambar(Request $request)
    {
        $kelompok = array_key_exists(
            (string) $request->query('kelompok'),
            GambarKata::KELOMPOK
        )
            ? $request->query('kelompok')
            : null;

        $kata = GambarKata::ambil($kelompok);

        return view('game-gambar', [
            'jenis' => 'gambar',
            'daftarJenis' => self::JENIS,
            'mode' => 'hiragana',
            'daftarMode' => self::MODE,
            'kelompok' => $kelompok,
            'daftarKelompok' => GambarKata::KELOMPOK,
            'jumlahKelompok' => GambarKata::jumlah(),
            'kata' => $kata,

            // Perlu empat pilihan untuk tiap soal
            'cukup' => count($kata) >= 4,
        ]);
    }

    /**
     * Mengambil pasangan acak sesuai mode yang dipilih.
     *
     * @return array<int, array{depan: string, belakang: string}>
     */
    private function ambilPasangan(string $mode, int $jumlah): array
    {
        $pasangan = match ($mode) {

            'hiragana', 'katakana' => Kana::script($mode)
                ->kelompok('gojuon')
                ->inRandomOrder()
                ->limit($jumlah)
                ->get()
                ->map(fn (Kana $k) => [
                    'depan' => $k->character,
                    'belakang' => $k->romaji,
                ]),

            'kanji-n5', 'kanji-n4' => Kanji::level(substr($mode, -2))
                ->inRandomOrder()
                ->limit($jumlah)
                ->get()
                ->map(fn (Kanji $k) => [
                    'depan' => $k->character,
                    'belakang' => $k->meaning,
                ]),

            default => Vocabulary::where('level', 'n5')
                ->whereNotNull('meaning')
                ->inRandomOrder()
                ->limit($jumlah)
                ->get()
                ->map(fn (Vocabulary $v) => [
                    'depan' => $v->japanese,
                    'belakang' => $v->meaning,
                ]),
        };

        // Arti yang kembar membuat dua kartu terlihat sama benar,
        // padahal pasangannya berbeda. Yang kembar dibuang.
        return $pasangan
            ->unique('belakang')
            ->values()
            ->all();
    }
}
