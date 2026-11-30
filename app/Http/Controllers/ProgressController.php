<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\PracticeAttempt;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ProgressController extends Controller
{
    /**
     * Halaman progres belajar milik pengguna yang sedang masuk.
     *
     * Susunannya menjawab tiga pertanyaan berurutan:
     * sudah sejauh mana, berikutnya apa, dan apa saja yang
     * sudah dikerjakan.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $daftar = $this->rincianPerBab($user->id);

        $totalBab = Chapter::available()->count();
        $babTuntas = $daftar->where('tuntas', true)->count();

        return view('progres', [
            'user' => $user,

            // Sudah sejauh mana
            'totalBab' => $totalBab,
            'babTuntas' => $babTuntas,
            'persen' => $totalBab > 0
                ? (int) round($babTuntas / $totalBab * 100)
                : 0,
            'angka' => $this->angkaRingkas($user->id, $daftar, $babTuntas),

            // Berikutnya apa
            'lanjut' => $this->babBerikutnya($daftar),

            // Apa saja yang sudah dikerjakan
            'aktivitas' => $this->aktivitasTerakhir($user->id),
            'daftar' => $daftar->groupBy(
                fn ($baris) => $baris['chapter']->book->title
            ),
            'nilaiTuntas' => PracticeAttempt::NILAI_TUNTAS,
        ]);
    }

    /**
     * Nilai terbaik tiap bab yang pernah dikerjakan.
     */
    private function rincianPerBab(int $userId): Collection
    {
        $ringkasan = PracticeAttempt::query()
            ->where('user_id', $userId)
            ->selectRaw('chapter_id')
            ->selectRaw('MAX(nilai) as nilai_terbaik')
            ->selectRaw('COUNT(*) as jumlah_percobaan')
            ->selectRaw('MAX(created_at) as terakhir')
            ->groupBy('chapter_id')
            ->get()
            ->keyBy('chapter_id');

        if ($ringkasan->isEmpty()) {
            return collect();
        }

        return Chapter::with('book')
            ->whereIn('id', $ringkasan->keys())
            ->orderBy('chapter_number')
            ->get()
            ->map(function (Chapter $chapter) use ($ringkasan) {
                $baris = $ringkasan[$chapter->id];
                $nilai = (int) $baris->nilai_terbaik;

                return [
                    'chapter' => $chapter,
                    'nilai' => $nilai,
                    'percobaan' => (int) $baris->jumlah_percobaan,
                    'terakhir' => $baris->terakhir,
                    'tuntas' => $nilai >= PracticeAttempt::NILAI_TUNTAS,
                ];
            });
    }

    /**
     * Empat angka ringkas yang cakupannya disebut jelas.
     *
     * @return array<int, array<string, mixed>>
     */
    private function angkaRingkas(
        int $userId,
        Collection $daftar,
        int $babTuntas
    ): array {
        $jumlahLatihan = PracticeAttempt::where('user_id', $userId)->count();
        $jumlahKuis = QuizAttempt::where('user_id', $userId)->count();

        // Rata-rata dihitung dari nilai terbaik tiap bab, bukan
        // dari semua percobaan, supaya latihan ulang tidak
        // menurunkan angkanya.
        $rataBab = $daftar->isEmpty() ? null : (int) round($daftar->avg('nilai'));

        $nilaiKuisTerbaik = QuizAttempt::where('user_id', $userId)->max('nilai');

        return [
            [
                'angka' => $babTuntas,
                'label' => 'Bab tuntas',
                'catatan' => 'nilai latihan ≥ ' . PracticeAttempt::NILAI_TUNTAS,
            ],
            [
                'angka' => $jumlahLatihan,
                'label' => 'Latihan bab',
                'catatan' => 'kali dikerjakan',
            ],
            [
                'angka' => $jumlahKuis,
                'label' => 'Kuis',
                'catatan' => 'kali dikerjakan',
            ],
            [
                'angka' => $rataBab !== null
                    ? $rataBab
                    : ($nilaiKuisTerbaik !== null ? (int) $nilaiKuisTerbaik : '—'),
                'label' => $rataBab !== null
                    ? 'Rata-rata bab'
                    : 'Nilai kuis terbaik',
                'catatan' => $rataBab !== null
                    ? 'dari nilai terbaik tiap bab'
                    : 'belum ada latihan bab',
            ],
        ];
    }

    /**
     * Bab yang paling masuk akal dikerjakan berikutnya:
     * yang sudah dicoba tapi belum tuntas lebih dulu, baru
     * bab tersedia yang belum pernah dibuka.
     *
     * @return array{chapter: Chapter, alasan: string, nilai: ?int}|null
     */
    private function babBerikutnya(Collection $daftar): ?array
    {
        $belumTuntas = $daftar
            ->where('tuntas', false)
            ->sortBy(fn ($baris) => $baris['chapter']->chapter_number)
            ->first();

        if ($belumTuntas !== null) {
            return [
                'chapter' => $belumTuntas['chapter'],
                'alasan' => 'Nilai terbaikmu belum sampai '
                    . PracticeAttempt::NILAI_TUNTAS . '. Coba sekali lagi.',
                'nilai' => $belumTuntas['nilai'],
            ];
        }

        $baru = Chapter::available()
            ->with('book')
            ->whereNotIn(
                'id',
                $daftar->map(fn ($baris) => $baris['chapter']->id)->all()
            )
            ->orderBy('chapter_number')
            ->first();

        if ($baru === null) {
            return null;
        }

        return [
            'chapter' => $baru,
            'alasan' => 'Bab ini belum pernah kamu buka.',
            'nilai' => null,
        ];
    }

    /**
     * Riwayat latihan dan kuis digabung jadi satu garis waktu.
     */
    private function aktivitasTerakhir(int $userId): Collection
    {
        $latihan = PracticeAttempt::with('chapter.book')
            ->where('user_id', $userId)
            ->latest()
            ->limit(8)
            ->get()
            ->filter(fn ($a) => $a->chapter !== null)
            ->map(fn ($a) => [
                'jenis' => 'Latihan bab',
                'ikon' => '練',
                'judul' => 'Bab ' . $a->chapter->chapter_number
                    . ' — ' . $a->chapter->title,
                'detail' => $a->benar . ' dari ' . $a->total . ' soal benar',
                'nilai' => $a->nilai,
                'waktu' => $a->created_at,
                'tautan' => route('materi.chapter', [
                    'course' => 'minna-no-nihongo',
                    'book' => $a->chapter->book->slug,
                    'chapter' => $a->chapter->slug,
                ]) . '#latihan',
            ])
            // Koleksi Eloquent yang kosong tidak ikut berubah
            // jadi koleksi biasa, padahal isinya array. Tanpa ini
            // merge() di bawah memperlakukannya sebagai model.
            ->toBase();

        $kuis = QuizAttempt::where('user_id', $userId)
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn ($a) => [
                'jenis' => 'Kuis ' . $a->jenisSingkat(),
                'ikon' => 'ク',
                'judul' => $a->sumber,
                'detail' => $a->arahLabel() . ' · ' . $a->benar . ' dari '
                    . $a->total . ' soal · rentetan ' . $a->rentetan,
                'nilai' => $a->nilai,
                'waktu' => $a->created_at,
                'tautan' => route('kuis'),
            ])
            ->toBase();

        return $latihan->merge($kuis)
            ->sortByDesc('waktu')
            ->take(8)
            ->values();
    }
}
