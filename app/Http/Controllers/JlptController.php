<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\ComprehensionItem;
use App\Models\Course;
use App\Models\GrammarPoint;
use App\Models\JlptQuestion;
use App\Models\Kana;
use App\Models\Kanji;
use App\Models\QuizAttempt;
use App\Models\Vocabulary;
use Illuminate\Http\Request;

/**
 * Halaman persiapan satu tingkat JLPT.
 *
 * Bukan jalur materi tersendiri: isinya mengumpulkan bahan
 * yang sudah ada di SHIRUBE lalu menyaringnya per tingkat,
 * supaya terlihat apa saja yang perlu dikuasai.
 */
class JlptController extends Controller
{
    /**
     * Tingkat JLPT dipetakan ke buku Minna no Nihongo yang
     * cakupan tata bahasanya setara.
     */
    private const BUKU_MINNA = [
        'n5' => 1,
        'n4' => 2,
    ];

    public function show(Request $request, Course $course)
    {
        abort_unless($course->is_available && $course->adalahJlpt(), 404);

        $level = $course->tingkat();

        $bagian = [
            $this->tambahBank($this->moji($level), 'moji', $level),
            $this->tambahBank($this->goi($level), 'goi', $level),
            $this->tambahBank($this->bunpou($level), 'bunpou', $level),
            $this->pemahaman('dokkai', $level),
            $this->pemahaman('choukai', $level),
        ];

        return view('jlpt', [
            'course' => $course,
            'level' => $level,
            'bagian' => $bagian,
            'jumlahSiap' => collect($bagian)->where('jumlah', '>', 0)->count(),
            'nilaiTerbaik' => $this->nilaiTerbaik($request),
        ]);
    }

    /**
     * Huruf: kana hanya ditagih di tingkat paling dasar,
     * sedangkan kanji disaring per tingkat.
     */
    private function moji(string $level): array
    {
        $kanji = Kanji::where('level', $level)->count();
        $kana = $level === 'n5' ? Kana::count() : 0;

        $rincian = [];

        if ($kana > 0) {
            $rincian[] = $kana . ' huruf kana';
        }

        if ($kanji > 0) {
            $rincian[] = $kanji . ' kanji';
        }

        $tautan = [];
        $latihan = [];

        if ($kana > 0) {
            $tautan[] = ['Tabel Kana', route('kana')];

            $latihan[] = ['Latihan Kana', [
                'jenis' => 'moji',
                'sumber' => 'level',
                'script' => 'hiragana',
                'arah' => 'kana_romaji',
                'jumlah' => 10,
            ]];
        }

        if ($kanji > 0) {
            $tautan[] = ['Daftar Kanji', route('kanji', ['level' => $level])];

            $latihan[] = ['Latihan Kanji', [
                'jenis' => 'moji',
                'sumber' => 'level',
                'level' => $level,
                'arah' => 'kanji_arti',
                'jumlah' => 10,
            ]];
        }

        return [
            'kunci' => 'moji',
            'jenisKuis' => 'moji',
            'lambang' => '文字',
            'nama' => 'Moji',
            'judul' => 'Huruf dan Kanji',
            'rincian' => $rincian,
            'jumlah' => $kana + $kanji,
            'tautan' => $tautan,
            'latihan' => $latihan,
            'kosong' => 'Belum ada kanji untuk tingkat ini.',
        ];
    }

    private function goi(string $level): array
    {
        $jumlah = Vocabulary::where('level', $level)->count();

        return [
            'kunci' => 'goi',
            'jenisKuis' => 'kosakata',
            'lambang' => '語彙',
            'nama' => 'Goi',
            'judul' => 'Kosakata',
            'rincian' => $jumlah > 0 ? [$jumlah . ' kosakata'] : [],
            'jumlah' => $jumlah,
            'tautan' => [],
            'latihan' => $jumlah > 0
                ? [
                    ['Jepang → Indonesia', [
                        'jenis' => 'kosakata',
                        'sumber' => 'level',
                        'level' => $level,
                        'arah' => 'jp_id',
                        'jumlah' => 10,
                    ]],
                    ['Indonesia → Jepang', [
                        'jenis' => 'kosakata',
                        'sumber' => 'level',
                        'level' => $level,
                        'arah' => 'id_jp',
                        'jumlah' => 10,
                    ]],
                ]
                : [],
            'kosong' => 'Belum ada kosakata untuk tingkat ini.',
        ];
    }

    /**
     * Pola kalimat belum diberi label tingkat sendiri, jadi
     * dihitung lewat buku Minna no Nihongo yang setara.
     */
    private function bunpou(string $level): array
    {
        $volume = self::BUKU_MINNA[$level] ?? null;

        $jumlah = 0;
        $tautan = [];
        $latihan = [];

        if ($volume !== null) {

            $jumlah = GrammarPoint::whereHas(
                'lesson.chapter.book',
                fn ($q) => $q->where('volume', $volume)
            )->count();

            $book = Book::where('volume', $volume)
                ->whereHas('course', fn ($q) => $q->where('category', 'book')
                    ->where('slug', 'minna-no-nihongo'))
                ->with('course')
                ->withMin('chapters', 'chapter_number')
                ->withMax('chapters', 'chapter_number')
                ->first();

            if ($book !== null) {
                $tautan[] = [
                    'Materi ' . $book->title,
                    route('materi.book', [
                        'course' => $book->course,
                        'book' => $book,
                    ]),
                ];

                if ($jumlah > 0) {
                    $latihan[] = ['Latihan Pola', [
                        'jenis' => 'pola',
                        'sumber' => 'minna',
                        'book_id' => $book->id,
                        'bab_dari' => $book->chapters_min_chapter_number ?? 1,
                        'bab_sampai' => $book->chapters_max_chapter_number ?? 50,
                        'arah' => 'pola',
                        'jumlah' => 10,
                    ]];
                }
            }
        }

        return [
            'kunci' => 'bunpou',
            'jenisKuis' => 'pola',
            'lambang' => '文法',
            'nama' => 'Bunpou',
            'judul' => 'Tata Bahasa',
            'rincian' => $jumlah > 0
                ? [$jumlah . ' pola kalimat']
                : [],
            'jumlah' => $jumlah,
            'tautan' => $tautan,
            'latihan' => $latihan,
            'kosong' => 'Belum ada pola kalimat untuk tingkat ini.',
        ];
    }

    /**
     * Dokkai dan choukai berasal dari bahan yang disiapkan
     * pengelola, dan hanya dihitung bila sudah lengkap.
     */
    private function pemahaman(string $tipe, string $level): array
    {
        $bahan = ComprehensionItem::published()
            ->tipe($tipe)
            ->where('level', $level)
            ->with('questions')
            ->get()
            ->filter(fn (ComprehensionItem $i) => $i->siap());

        $jumlahSoal = $bahan->sum(fn ($i) => $i->questions->count());

        $nama = $tipe === 'dokkai' ? 'Dokkai' : 'Choukai';

        return [
            'kunci' => $tipe,
            'jenisKuis' => $tipe,
            'lambang' => $tipe === 'dokkai' ? '読解' : '聴解',
            'nama' => $nama,
            'judul' => $tipe === 'dokkai' ? 'Bacaan' : 'Menyimak',
            'rincian' => $bahan->isEmpty()
                ? []
                : [
                    $bahan->count() . ($tipe === 'dokkai'
                        ? ' bacaan'
                        : ' rekaman'),
                    $jumlahSoal . ' soal',
                ],
            'jumlah' => $bahan->count(),
            'tautan' => [],
            'latihan' => $bahan->isEmpty()
                ? []
                : [
                    ['Latihan ' . $nama, [
                        'jenis' => $tipe,
                        'sumber' => 'level',
                        'level' => $level,
                        'arah' => $tipe,
                        'jumlah' => min(10, max(5, $jumlahSoal)),
                    ]],
                ],
            'kosong' => 'Bahan ' . $nama . ' belum disiapkan pengelola.',
        ];
    }

    /**
     * Menambahkan latihan dari bank soal bila bagian ini sudah
     * punya soal karangan untuk tingkat tersebut.
     */
    private function tambahBank(array $item, string $bagian, string $level): array
    {
        $jumlah = JlptQuestion::published()
            ->where('level', $level)
            ->bagian($bagian)
            ->count();

        if ($jumlah === 0) {
            return $item;
        }

        $item['rincian'][] = $jumlah . ' soal ujian';

        $item['latihan'][] = ['Soal Ujian', [
            'jenis' => JlptQuestion::JENIS_KUIS[$bagian],
            'sumber' => 'bank',
            'level' => $level,
            'arah' => $this->arahBank($bagian),
            'jumlah' => min(10, max(5, $jumlah)),
        ]];

        $item['jumlah'] += $jumlah;

        return $item;
    }

    /**
     * Arah soal tidak berlaku untuk soal karangan, tetapi tetap
     * harus diisi agar lolos pemeriksaan halaman kuis.
     */
    private function arahBank(string $bagian): string
    {
        return match ($bagian) {
            'goi' => 'jp_id',
            'bunpou' => 'pola',
            default => 'kanji_arti',
        };
    }

    /**
     * Nilai kuis tertinggi pengguna untuk tiap jenis soal.
     */
    private function nilaiTerbaik(Request $request)
    {
        if ($request->user() === null) {
            return collect();
        }

        return QuizAttempt::where('user_id', $request->user()->id)
            ->selectRaw('jenis, MAX(nilai) as nilai')
            ->groupBy('jenis')
            ->pluck('nilai', 'jenis');
    }
}
