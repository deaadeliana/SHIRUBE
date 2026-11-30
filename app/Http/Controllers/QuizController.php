<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\ComprehensionItem;
use App\Models\Exercise;
use App\Models\JlptQuestion;
use App\Models\Kana;
use App\Models\Kanji;
use App\Models\QuizAttempt;
use App\Models\Vocabulary;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class QuizController extends Controller
{
    /**
     * Kunci session tempat soal kuis disimpan.
     */
    private const KUNCI_SESI = 'kuis.sesi';
    private const KUNCI_HASIL = 'kuis.hasil';

    /**
     * Jumlah pilihan jawaban pada tiap soal.
     */
    private const JUMLAH_PILIHAN = 4;

    /**
     * Batas atas jumlah soal dalam satu sesi.
     */
    private const MAKS_SOAL = 50;

    /**
     * Halaman pengaturan kuis.
     */
    public function index()
    {
        $books = Book::available()
            ->with(['chapters' => fn ($q) => $q->available()->orderBy('chapter_number')])
            ->orderBy('volume')
            ->get();

        // Satu daftar tingkat untuk semua jenis soal. Kalau
        // dipisah per jenis, radio dengan nama sama akan saling
        // melepas centang karena masih satu kelompok.
        $jumlahKosakata = Vocabulary::selectRaw('level, COUNT(*) as jumlah')
            ->whereNotNull('level')
            ->groupBy('level')
            ->pluck('jumlah', 'level');

        $jumlahKanji = Kanji::selectRaw('level, COUNT(*) as jumlah')
            ->groupBy('level')
            ->pluck('jumlah', 'level');

        $levels = $jumlahKosakata->keys()
            ->merge($jumlahKanji->keys())
            ->unique()
            ->sortDesc()
            ->values();

        // Bahan dokkai dan choukai yang sudah siap dipakai
        $bahan = ComprehensionItem::published()
            ->withCount('questions')
            ->get()
            ->filter(fn (ComprehensionItem $i) => $i->siap());

        return view('kuis.index', [
            'books' => $books,
            'levels' => $levels,
            'jumlahKosakata' => $jumlahKosakata,
            'jumlahKanji' => $jumlahKanji,
            'totalKanji' => Kanji::count(),
            'totalKana' => Kana::count(),
            'jumlahBank' => JlptQuestion::published()
                ->selectRaw('level, bagian, COUNT(*) as n')
                ->groupBy('level', 'bagian')
                ->get()
                ->groupBy('bagian')
                ->map(fn ($baris) => $baris->pluck('n', 'level')),
            'jumlahSoalBahan' => [
                'dokkai' => $bahan->where('type', 'dokkai')
                    ->sum('questions_count'),
                'choukai' => $bahan->where('type', 'choukai')
                    ->sum('questions_count'),
            ],
        ]);
    }

    /**
     * Menyusun soal lalu memulai sesi kuis.
     */
    public function start(Request $request)
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(QuizAttempt::JENIS_AKTIF)],
            'sumber' => ['required', Rule::in(['minna', 'level', 'bank'])],
            'script' => ['nullable', Rule::in(array_keys(Kana::SCRIPTS))],
            'book_id' => ['nullable', 'integer', 'exists:books,id'],
            'bab_dari' => ['nullable', 'integer', 'min:1', 'max:50'],
            'bab_sampai' => ['nullable', 'integer', 'min:1', 'max:50'],
            'level' => ['nullable', 'string', 'max:4'],
            'arah' => ['required', Rule::in(array_keys(QuizAttempt::ARAH))],
            'jumlah' => ['required', 'integer', 'min:5', 'max:' . self::MAKS_SOAL],
        ]);

        // Dokkai dan choukai hanya punya satu sumber
        if (in_array($data['jenis'], ['dokkai', 'choukai'], true)) {
            $data['sumber'] = 'level';
        }

        // Moji tidak punya bab, jadi per tingkat atau bank soal
        if ($data['jenis'] === 'moji' && $data['sumber'] === 'minna') {
            $data['sumber'] = 'level';
        }

        // Pola kalimat dari bab Minna, kecuali diminta dari bank
        if ($data['jenis'] === 'pola' && $data['sumber'] === 'level') {
            $data['sumber'] = 'minna';
        }

        [$pool, $sumberLabel] = $this->ambilPool($data);

        // Soal yang pilihannya sudah tertulis di datanya sendiri
        // cukup butuh satu butir; soal yang pengecohnya diambil
        // dari data lain perlu setidaknya sebanyak pilihannya.
        $minimal = $this->pilihanSendiri($data['jenis'], $data['sumber'])
            ? 1
            : self::JUMLAH_PILIHAN;

        if ($pool->count() < $minimal) {
            return back()
                ->withInput()
                ->withErrors([
                    'jumlah' => 'Pilihan ini belum punya cukup soal. '
                        . 'Perluas rentang bab, ganti tingkat, atau '
                        . 'pilih bagian lain.',
                ]);
        }

        $soal = $this->susunSoal(
            $data['jenis'],
            $data['arah'],
            $pool,
            min($data['jumlah'], $pool->count()),
            $data['sumber']
        );

        $request->session()->put(self::KUNCI_SESI, [
            'jenis' => $data['jenis'],
            'arah' => $data['arah'],
            'sumber' => $sumberLabel,
            'pengaturan' => $data,
            'soal' => $soal,
        ]);

        $request->session()->forget(self::KUNCI_HASIL);

        return redirect()->route('kuis.main');
    }

    /**
     * Halaman permainan kuis.
     */
    public function play(Request $request)
    {
        $sesi = $request->session()->get(self::KUNCI_SESI);

        if ($sesi === null) {
            return redirect()
                ->route('kuis')
                ->with('info', 'Atur dulu kuis yang ingin kamu kerjakan.');
        }

        return view('kuis.main', [
            'sesi' => $sesi,
            'jenisLabel' => QuizAttempt::JENIS[$sesi['jenis']],
            'arahLabel' => QuizAttempt::ARAH[$sesi['arah']],
        ]);
    }

    /**
     * Menerima jawaban lalu menilainya di sisi server.
     */
    public function submit(Request $request)
    {
        $sesi = $request->session()->get(self::KUNCI_SESI);

        if ($sesi === null) {
            return redirect()->route('kuis');
        }

        $request->validate([
            'jawaban' => ['nullable', 'array'],
            'jawaban.*' => ['nullable', 'integer', 'min:0', 'max:9'],
        ]);

        $jawaban = $request->input('jawaban', []);

        $benar = 0;
        $rentetan = 0;
        $rentetanTerpanjang = 0;
        $rincian = [];

        foreach ($sesi['soal'] as $nomor => $soal) {
            $dipilih = $jawaban[$nomor] ?? null;
            $tepat = $dipilih !== null
                && (int) $dipilih === (int) $soal['kunci'];

            if ($tepat) {
                $benar++;
                $rentetan++;
                $rentetanTerpanjang = max($rentetanTerpanjang, $rentetan);
            } else {
                $rentetan = 0;
            }

            $rincian[] = [
                'prompt' => $soal['prompt'],
                'hint' => $soal['hint'],
                'kunci' => $soal['pilihan'][$soal['kunci']],
                'dijawab' => $dipilih !== null
                    ? ($soal['pilihan'][$dipilih] ?? null)
                    : null,
                'catatan' => $soal['catatan'],
                'contoh' => $soal['contoh'] ?? null,
                'bahan' => $soal['bahan'] ?? null,
                'tepat' => $tepat,
            ];
        }

        $total = count($sesi['soal']);
        $nilai = $total > 0 ? (int) round($benar / $total * 100) : 0;

        $hasil = [
            'jenis' => $sesi['jenis'],
            'arah' => $sesi['arah'],
            'sumber' => $sesi['sumber'],
            'total' => $total,
            'benar' => $benar,
            'nilai' => $nilai,
            'rentetan' => $rentetanTerpanjang,
            'rincian' => $rincian,
            'pengaturan' => $sesi['pengaturan'],
        ];

        if ($request->user() !== null && $total > 0) {
            QuizAttempt::create([
                'user_id' => $request->user()->id,
                'jenis' => $sesi['jenis'],
                'arah' => $sesi['arah'],
                'sumber' => $sesi['sumber'],
                'total' => $total,
                'benar' => $benar,
                'nilai' => $nilai,
                'rentetan' => $rentetanTerpanjang,
            ]);

            $hasil['tersimpan'] = true;
        }

        $request->session()->put(self::KUNCI_HASIL, $hasil);
        $request->session()->forget(self::KUNCI_SESI);

        return redirect()->route('kuis.hasil');
    }

    /**
     * Mengalirkan rekaman choukai. Disimpan di luar folder
     * publik, jadi hanya bahan yang sudah tayang yang terbuka.
     */
    public function audio(ComprehensionItem $item)
    {
        abort_unless($item->is_published && $item->adalahChoukai(), 404);
        abort_if($item->audio_path === null, 404);

        $disk = Storage::disk(ComprehensionItem::DISK);

        abort_unless($disk->exists($item->audio_path), 404);

        return $disk->response($item->audio_path, $item->audio_name, [
            'Content-Type' => $item->audio_mime ?? 'audio/mpeg',
        ]);
    }

    /**
     * Halaman hasil kuis.
     */
    public function result(Request $request)
    {
        $hasil = $request->session()->get(self::KUNCI_HASIL);

        if ($hasil === null) {
            return redirect()->route('kuis');
        }

        return view('kuis.hasil', [
            'hasil' => $hasil,
            'jenisLabel' => QuizAttempt::JENIS[$hasil['jenis']],
            'arahLabel' => QuizAttempt::ARAH[$hasil['arah']],
        ]);
    }

    /*
    |--------------------------------------------------------------------
    | Penyusunan soal
    |--------------------------------------------------------------------
    */

    /**
     * Mengambil kumpulan data sesuai jenis dan sumber yang dipilih,
     * beserta keterangan sumbernya untuk ditampilkan.
     *
     * @return array{0: Collection, 1: string}
     */
    /**
     * Jenis soal yang pilihan jawabannya sudah tersimpan
     * bersama soalnya, bukan dirakit dari data lain.
     */
    private function pilihanSendiri(string $jenis, ?string $sumber = null): bool
    {
        if ($sumber === 'bank') {
            return true;
        }

        return in_array($jenis, ['pola', 'dokkai', 'choukai'], true);
    }

    private function ambilPool(array $data): array
    {
        // Bank soal berisi soal karangan, jadi dipakai apa adanya
        if (($data['sumber'] ?? null) === 'bank') {
            return $this->poolBank($data);
        }

        // Moji mencakup kana dan kanji; yang membedakan arahnya
        if ($data['jenis'] === 'moji') {
            return in_array(
                $data['arah'],
                ['kana_romaji', 'romaji_kana'],
                true
            )
                ? $this->poolKana($data)
                : $this->poolKanji($data);
        }

        if (in_array($data['jenis'], ['dokkai', 'choukai'], true)) {
            return $this->poolBahan($data);
        }

        if ($data['jenis'] === 'pola') {
            [$ids, $label] = $this->babTerpilih($data);

            $pool = Exercise::query()
                ->where('type', Exercise::TYPE_MULTIPLE_CHOICE)
                ->whereHas(
                    'lesson',
                    fn ($q) => $q->where('type', 'practice')
                        ->whereIn('chapter_id', $ids)
                )
                ->with('lesson.chapter')
                ->get()
                ->map(fn (Exercise $e) => [
                    'id' => $e->id,
                    'pertanyaan' => $e->question,
                    'pilihan' => $e->options ?? [],
                    'kunci' => (int) $e->answer_index,
                    'catatan' => 'Bab ' . $e->lesson->chapter->chapter_number
                        . ' — ' . $e->lesson->chapter->title,
                ]);

            return [$pool, $label];
        }

        // Kosakata
        if (($data['sumber'] ?? 'minna') === 'level') {
            $level = $data['level'] ?? 'n5';

            $pool = Vocabulary::where('level', $level)
                ->with('lesson.chapter')
                ->get();

            $label = 'Kosakata ' . strtoupper($level);
        } else {
            [$ids, $label] = $this->babTerpilih($data);

            $pool = Vocabulary::whereHas(
                'lesson',
                fn ($q) => $q->where('type', 'vocabulary')
                    ->whereIn('chapter_id', $ids)
            )
                ->with('lesson.chapter')
                ->get();
        }

        $pool = $pool->map(fn (Vocabulary $v) => [
            'id' => $v->id,
            'jp' => $v->japanese,
            'baca' => $v->romaji,
            'arti' => $v->meaning,
            'catatan' => $v->lesson?->chapter
                ? 'Bab ' . $v->lesson->chapter->chapter_number
                    . ' — ' . $v->lesson->chapter->title
                : null,
        ]);

        return [$pool, $label];
    }

    /**
     * Soal karangan dari bank soal JLPT.
     *
     * @return array{0: Collection, 1: string}
     */
    private function poolBank(array $data): array
    {
        $level = $data['level'] ?? 'n5';

        $bagian = JlptQuestion::bagianUntukJenis($data['jenis']);

        $pool = $bagian === null
            ? collect()
            : JlptQuestion::published()
                ->where('level', $level)
                ->bagian($bagian)
                ->orderBy('sort_order')
                ->get()
                ->map(fn (JlptQuestion $s) => [
                    'id' => $s->id,
                    'pertanyaan' => $s->instruksi
                        ? $s->instruksi . "\n" . $s->question
                        : $s->question,
                    'pilihan' => $s->options ?? [],
                    'kunci' => $s->answer_index,
                    'catatan' => $s->explanation,
                ]);

        return [
            $pool,
            'Bank Soal ' . strtoupper($level)
                . ($bagian ? ' · ' . JlptQuestion::BAGIAN[$bagian] : ''),
        ];
    }

    /**
     * Kumpulan kanji pada satu tingkat JLPT.
     *
     * @return array{0: Collection, 1: string}
     */
    private function poolKanji(array $data): array
    {
        $level = $data['level'] ?? 'n5';

        $pool = Kanji::level($level)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Kanji $k) => [
                'id' => $k->id,
                'jp' => $k->character,
                'baca' => $k->caraBaca(),
                'arti' => $k->meaning,

                // Dikosongkan supaya tidak ada petunjuk saat
                // soal ditampilkan
                'catatan' => null,

                // Contoh kata hanya dipakai pada tinjauan jawaban
                'contoh' => $k->example
                    ? $k->example . ' (' . $k->example_reading . ') — '
                        . $k->example_meaning
                    : null,
            ]);

        return [$pool, 'Kanji ' . strtoupper($level)];
    }

    /**
     * Kumpulan huruf kana, hiragana atau katakana.
     *
     * @return array{0: Collection, 1: string}
     */
    private function poolKana(array $data): array
    {
        $script = $data['script'] ?? 'hiragana';

        $daftar = Kana::script($script)
            ->orderBy('sort_order')
            ->get();

        $pool = $daftar->map(fn (Kana $k) => [
            'id' => $k->id,
            'jp' => $k->character,

            // Kana tidak punya petunjuk lain selain jawabannya
            'baca' => null,
            'arti' => $k->romaji,
            'catatan' => Kana::KELOMPOK[$k->kelompok] ?? null,
        ]);

        return [
            $pool,
            Kana::SCRIPTS[$script] . ' · ' . $daftar->count() . ' huruf',
        ];
    }

    /**
     * Soal dokkai atau choukai beserta bahan yang menyertainya.
     *
     * @return array{0: Collection, 1: string}
     */
    private function poolBahan(array $data): array
    {
        $tipe = $data['jenis'];
        $level = $data['level'] ?? 'n5';

        $bahan = ComprehensionItem::published()
            ->tipe($tipe)
            ->where('level', $level)
            ->with('questions')
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (ComprehensionItem $i) => $i->siap());

        $pool = $bahan->flatMap(
            fn (ComprehensionItem $item) => $item->questions->map(
                fn ($soal) => [
                    'id' => $soal->id,
                    'pertanyaan' => $soal->question,
                    'pilihan' => $soal->options ?? [],
                    'kunci' => $soal->answer_index,
                    'catatan' => $soal->explanation,

                    // Bahan yang ditampilkan bersama soalnya
                    'bahan' => [
                        'judul' => $item->title,
                        'tipe' => $item->adalahChoukai() ? 'audio' : 'teks',
                        'teks' => $item->body,
                        'audio' => $item->adalahChoukai()
                            ? route('kuis.audio', $item)
                            : null,
                        'naskah' => $item->transcript,
                    ],
                ]
            )
        )->values();

        $label = ComprehensionItem::TIPE[$tipe] . ' · ' . strtoupper($level);

        return [$pool, $label];
    }

    /**
     * Menentukan bab mana saja yang dipilih pengguna.
     *
     * @return array{0: array<int, int>, 1: string}
     */
    private function babTerpilih(array $data): array
    {
        $book = Book::findOrFail($data['book_id'] ?? 0);

        $dari = $data['bab_dari'] ?? 1;
        $sampai = $data['bab_sampai'] ?? 50;

        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $chapters = $book->chapters()
            ->available()
            ->whereBetween('chapter_number', [$dari, $sampai])
            ->orderBy('chapter_number')
            ->get();

        $label = $book->title;

        if ($chapters->isNotEmpty()) {
            $label .= ' · Bab ' . $chapters->first()->chapter_number;

            if ($chapters->count() > 1) {
                $label .= '–' . $chapters->last()->chapter_number;
            }
        }

        return [$chapters->pluck('id')->all(), $label];
    }

    /**
     * Menyusun daftar soal pilihan ganda dari kumpulan data.
     *
     * Kunci jawaban ikut dikirim ke halaman agar umpan balik
     * muncul seketika, tetapi penilaian akhir tetap dihitung
     * ulang di server berdasarkan data session.
     */
    private function susunSoal(
        string $jenis,
        string $arah,
        Collection $pool,
        int $jumlah,
        ?string $sumber = null
    ): array {
        if ($this->pilihanSendiri($jenis, $sumber)) {
            return $pool->shuffle()
                ->take($jumlah)
                ->values()
                ->map(fn ($item) => [
                    'prompt' => $item['pertanyaan'],
                    'hint' => null,
                    'pilihan' => $item['pilihan'],
                    'kunci' => $item['kunci'],
                    'catatan' => $item['catatan'],
                    'contoh' => null,
                    'bahan' => $item['bahan'] ?? null,
                ])
                ->all();
        }

        // Menentukan bagian mana yang ditanyakan dan mana jawabannya
        [$medanSoal, $medanJawab, $pakaiHint] = match ($arah) {
            'id_jp' => ['arti', 'jp', false],
            'kana_romaji' => ['jp', 'arti', false],
            'romaji_kana' => ['arti', 'jp', false],
            'kanji_arti' => ['jp', 'arti', false],
            'arti_kanji' => ['arti', 'jp', false],
            'kanji_baca' => ['jp', 'baca', false],
            default => ['jp', 'arti', true],
        };

        // Membuang data yang bagian jawabannya kosong
        $pool = $pool->filter(
            fn ($item) => filled($item[$medanJawab] ?? null)
                && filled($item[$medanSoal] ?? null)
        )->values();

        $terpilih = $pool->shuffle()->take($jumlah)->values();

        return $terpilih->map(function ($item) use (
            $pool,
            $medanSoal,
            $medanJawab,
            $pakaiHint
        ) {
            $benar = $item[$medanJawab];

            // Pengecoh diambil dari data lain yang jawabannya berbeda
            $pengecoh = $pool
                ->where('id', '!=', $item['id'])
                ->pluck($medanJawab)
                ->filter(fn ($nilai) => $nilai !== $benar)
                ->unique()
                ->shuffle()
                ->take(self::JUMLAH_PILIHAN - 1)
                ->values()
                ->all();

            $pilihan = collect([$benar, ...$pengecoh])->shuffle()->values();

            return [
                'prompt' => $item[$medanSoal],
                'hint' => $pakaiHint ? ($item['baca'] ?? null) : null,
                'pilihan' => $pilihan->all(),
                'kunci' => $pilihan->search($benar),
                'catatan' => $item['catatan'] ?? null,
                'contoh' => $item['contoh'] ?? null,
                'bahan' => null,
            ];
        })->all();
    }

}
