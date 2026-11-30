<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\PracticeAttempt;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Alur belajar untuk pemula.
 *
 * Urutannya sengaja menunda kanji: huruf kana dulu, lalu kata
 * dan kalimat pertama, baru kanji dicicil menempel pada kata
 * yang sudah dikenal.
 */
class AlurController extends Controller
{
    /**
     * Nilai kuis yang dianggap cukup untuk lanjut.
     */
    private const NILAI_LANJUT = 80;

    public function index(Request $request)
    {
        $user = $request->user();

        $bukuSatu = Book::where('volume', 1)
            ->whereHas('course', fn ($q) => $q->where('slug', 'minna-no-nihongo'))
            ->with('course')
            ->first();

        $tuntas = $this->babTuntas($user);

        $langkah = [
            $this->hiragana($user),
            $this->katakana($user),
            $this->kalimatPertama($bukuSatu, $tuntas),
            $this->kanji($user),
            $this->lanjutBab($bukuSatu, $tuntas),
            $this->siapUjian(),
        ];

        // Langkah berjalan adalah yang pertama belum selesai
        $berjalan = null;

        foreach ($langkah as $i => $item) {
            if (! $item['selesai']) {
                $berjalan = $i;
                break;
            }
        }

        return view('alur', [
            'langkah' => $langkah,
            'berjalan' => $berjalan,
            'jumlahSelesai' => collect($langkah)->where('selesai', true)->count(),
            'masuk' => $user !== null,
        ]);
    }

    /*
    |--------------------------------------------------------------
    | Tiap langkah
    |--------------------------------------------------------------
    */

    private function hiragana($user): array
    {
        $nilai = $this->nilaiKana($user, 'Hiragana');

        return [
            'nomor' => 1,
            'lambang' => 'あ',
            'judul' => 'Kuasai Hiragana',
            'alasan' => 'Hampir semua tulisan Jepang memakai hiragana. '
                . 'Tanpa ini, materi berikutnya tidak terbaca.',
            'target' => 'Nilai kuis Hiragana minimal '
                . self::NILAI_LANJUT . '.',
            'nilai' => $nilai,
            'selesai' => $nilai !== null && $nilai >= self::NILAI_LANJUT,
            'tautan' => [
                ['Tabel Hiragana', route('kana', ['script' => 'hiragana'])],
                ['Kartu Belajar', route('kana.belajar', ['script' => 'hiragana'])],
                ['Latihan Menulis', route('tulis', ['huruf' => 'あ'])],
            ],
            'latihan' => [
                'jenis' => 'moji',
                'sumber' => 'level',
                'script' => 'hiragana',
                'arah' => 'kana_romaji',
                'jumlah' => 20,
            ],
        ];
    }

    private function katakana($user): array
    {
        $nilai = $this->nilaiKana($user, 'Katakana');

        return [
            'nomor' => 2,
            'lambang' => 'ア',
            'judul' => 'Lanjut ke Katakana',
            'alasan' => 'Dipakai untuk kata serapan seperti テレビ dan '
                . 'コーヒー. Bentuknya lebih kaku, biasanya lebih cepat hafal.',
            'target' => 'Nilai kuis Katakana minimal '
                . self::NILAI_LANJUT . '.',
            'nilai' => $nilai,
            'selesai' => $nilai !== null && $nilai >= self::NILAI_LANJUT,
            'tautan' => [
                ['Tabel Katakana', route('kana', ['script' => 'katakana'])],
                ['Kartu Belajar', route('kana.belajar', ['script' => 'katakana'])],
                ['Latihan Menulis', route('tulis', ['huruf' => 'ア'])],
            ],
            'latihan' => [
                'jenis' => 'moji',
                'sumber' => 'level',
                'script' => 'katakana',
                'arah' => 'kana_romaji',
                'jumlah' => 20,
            ],
        ];
    }

    private function kalimatPertama(?Book $buku, Collection $tuntas): array
    {
        $babAwal = range(1, 5);
        $sudah = $this->hitungTuntas($buku, $babAwal, $tuntas);

        return [
            'nomor' => 3,
            'lambang' => '文',
            'judul' => 'Kata dan Kalimat Pertama',
            'alasan' => 'Bab 1–5 Minna no Nihongo: memperkenalkan diri, '
                . 'kata tunjuk, angka, dan waktu. Masih ditulis dengan '
                . 'kana, jadi belum perlu kanji.',
            'target' => 'Tuntaskan latihan bab 1 sampai 5.',
            'nilai' => null,
            'kemajuan' => $sudah . ' dari 5 bab',
            'selesai' => $sudah >= 5,
            'tautan' => $buku !== null
                ? [[
                    'Buka Bab 1–5',
                    route('materi.book', [
                        'course' => $buku->course,
                        'book' => $buku,
                    ]),
                ]]
                : [],
            'latihan' => $buku !== null
                ? [
                    'jenis' => 'kosakata',
                    'sumber' => 'minna',
                    'book_id' => $buku->id,
                    'bab_dari' => 1,
                    'bab_sampai' => 5,
                    'arah' => 'jp_id',
                    'jumlah' => 10,
                ]
                : null,
        ];
    }

    private function kanji($user): array
    {
        $nilai = $this->nilaiKuis(
            $user,
            'moji',
            ['kanji_arti', 'arti_kanji', 'kanji_baca']
        );

        return [
            'nomor' => 4,
            'lambang' => '漢',
            'judul' => 'Mulai Cicil Kanji',
            'alasan' => 'Baru di sini, bukan di awal. Kanji jauh lebih '
                . 'mudah menempel kalau katanya sudah kamu kenal — 日 dan '
                . '本 terasa masuk akal setelah tahu にほん.',
            'target' => 'Nilai kuis Kanji minimal '
                . PracticeAttempt::NILAI_TUNTAS . '. '
                . 'Cukup 5–10 kanji per minggu.',
            'nilai' => $nilai,
            'selesai' => $nilai !== null
                && $nilai >= PracticeAttempt::NILAI_TUNTAS,
            'tautan' => [
                ['Daftar Kanji N5', route('kanji', ['level' => 'n5'])],
                ['Kartu Belajar', route('kanji.belajar', ['level' => 'n5'])],
                ['Latihan Menulis', route('tulis', ['huruf' => '日'])],
            ],
            'latihan' => [
                'jenis' => 'moji',
                'sumber' => 'level',
                'level' => 'n5',
                'arah' => 'kanji_arti',
                'jumlah' => 10,
            ],
        ];
    }

    private function lanjutBab(?Book $buku, Collection $tuntas): array
    {
        $babLanjut = range(6, 25);
        $sudah = $this->hitungTuntas($buku, $babLanjut, $tuntas);

        return [
            'nomor' => 5,
            'lambang' => '続',
            'judul' => 'Lanjutkan Bab 6–25',
            'alasan' => 'Tata bahasanya bertambah sedikit demi sedikit. '
                . 'Jalankan bersamaan dengan kanji — satu bab baru, '
                . 'beberapa kanji baru.',
            'target' => 'Tuntaskan latihan bab 6 sampai 25.',
            'nilai' => null,
            'kemajuan' => $sudah . ' dari 20 bab',
            'selesai' => $sudah >= 20,
            'tautan' => $buku !== null
                ? [[
                    'Buka Daftar Bab',
                    route('materi.book', [
                        'course' => $buku->course,
                        'book' => $buku,
                    ]),
                ]]
                : [],
            'latihan' => null,
        ];
    }

    private function siapUjian(): array
    {
        return [
            'nomor' => 6,
            'lambang' => '試',
            'judul' => 'Siapkan Diri untuk N5',
            'alasan' => 'Setelah bab 1–25 selesai, cakupanmu sudah '
                . 'setara N5. Pakai daftar periksa untuk melihat bagian '
                . 'mana yang masih perlu diulang.',
            'target' => 'Semua bagian di daftar periksa N5 berwarna.',
            'nilai' => null,
            'selesai' => false,
            'tautan' => [
                ['Daftar Periksa N5', route('materi.course', 'jlpt-n5')],
            ],
            'latihan' => null,
        ];
    }

    /*
    |--------------------------------------------------------------
    | Pembantu
    |--------------------------------------------------------------
    */

    /**
     * Nilai kuis kana tertinggi untuk satu aksara.
     *
     * Aksaranya tidak disimpan sebagai kolom sendiri, jadi
     * dicocokkan lewat keterangan sumber kuisnya.
     */
    private function nilaiKana($user, string $script): ?int
    {
        if ($user === null) {
            return null;
        }

        return QuizAttempt::where('user_id', $user->id)
            ->where('jenis', 'moji')
            ->whereIn('arah', ['kana_romaji', 'romaji_kana'])
            ->where('sumber', 'like', $script . '%')
            ->max('nilai');
    }

    private function nilaiKuis($user, string $jenis, array $arah): ?int
    {
        if ($user === null) {
            return null;
        }

        return QuizAttempt::where('user_id', $user->id)
            ->where('jenis', $jenis)
            ->whereIn('arah', $arah)
            ->max('nilai');
    }

    /**
     * Bab yang nilai latihan terbaiknya sudah mencapai batas tuntas.
     */
    private function babTuntas($user): Collection
    {
        if ($user === null) {
            return collect();
        }

        return PracticeAttempt::where('user_id', $user->id)
            ->selectRaw('chapter_id, MAX(nilai) as nilai')
            ->groupBy('chapter_id')
            ->having('nilai', '>=', PracticeAttempt::NILAI_TUNTAS)
            ->pluck('nilai', 'chapter_id');
    }

    private function hitungTuntas(
        ?Book $buku,
        array $nomorBab,
        Collection $tuntas
    ): int {
        if ($buku === null || $tuntas->isEmpty()) {
            return 0;
        }

        return $buku->chapters()
            ->whereIn('chapter_number', $nomorBab)
            ->whereIn('id', $tuntas->keys())
            ->count();
    }
}
