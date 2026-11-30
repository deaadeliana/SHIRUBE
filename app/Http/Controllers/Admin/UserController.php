<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\PracticeAttempt;
use App\Models\QuizAttempt;
use App\Models\User;

class UserController extends Controller
{
    /**
     * Daftar pengguna beserta ringkasan belajarnya.
     */
    public function index()
    {
        $users = User::query()
            ->withCount(['practiceAttempts', 'quizAttempts'])
            ->orderByDesc('created_at')
            ->get();

        $tuntas = $this->babTuntasPerPengguna();
        $terakhir = $this->aktivitasTerakhirPerPengguna();

        $users->each(function (User $user) use ($tuntas, $terakhir) {
            $user->bab_tuntas = $tuntas[$user->id] ?? 0;
            $user->aktivitas_terakhir = $terakhir[$user->id] ?? null;
        });

        $aktifSepekan = $users->filter(
            fn ($u) => $u->aktivitas_terakhir !== null
                && $u->aktivitas_terakhir->greaterThan(now()->subDays(7))
        )->count();

        return view('admin.pengguna.index', [
            'users' => $users,
            'totalBab' => Chapter::available()->count(),
            'ringkasan' => [
                ['angka' => $users->count(), 'label' => 'Pengguna terdaftar'],
                ['angka' => $aktifSepekan, 'label' => 'Aktif 7 hari terakhir'],
                [
                    'angka' => $users->sum('practice_attempts_count'),
                    'label' => 'Latihan bab dikerjakan',
                ],
                [
                    'angka' => $users->sum('quiz_attempts_count'),
                    'label' => 'Kuis dikerjakan',
                ],
            ],
        ]);
    }

    /**
     * Rincian progres satu pengguna.
     */
    public function show(User $user)
    {
        $ringkasan = PracticeAttempt::query()
            ->where('user_id', $user->id)
            ->selectRaw('chapter_id')
            ->selectRaw('MAX(nilai) as nilai_terbaik')
            ->selectRaw('COUNT(*) as jumlah_percobaan')
            ->selectRaw('MAX(created_at) as terakhir')
            ->groupBy('chapter_id')
            ->get()
            ->keyBy('chapter_id');

        $chapters = $ringkasan->isEmpty()
            ? collect()
            : Chapter::with('book')
                ->whereIn('id', $ringkasan->keys())
                ->orderBy('chapter_number')
                ->get();

        return view('admin.pengguna.show', [
            'user' => $user,
            'ringkasan' => $ringkasan,
            'chapters' => $chapters,
            'totalBab' => Chapter::available()->count(),
            'nilaiTuntas' => PracticeAttempt::NILAI_TUNTAS,
            'kuis' => QuizAttempt::where('user_id', $user->id)
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    /**
     * Jumlah bab tuntas tiap pengguna.
     */
    private function babTuntasPerPengguna()
    {
        return PracticeAttempt::selectRaw('user_id, chapter_id')
            ->selectRaw('MAX(nilai) as nilai_terbaik')
            ->groupBy('user_id', 'chapter_id')
            ->get()
            ->filter(
                fn ($baris) => $baris->nilai_terbaik
                    >= PracticeAttempt::NILAI_TUNTAS
            )
            ->groupBy('user_id')
            ->map->count();
    }

    /**
     * Waktu aktivitas terakhir tiap pengguna, dari latihan
     * maupun kuis, mana yang lebih baru.
     */
    private function aktivitasTerakhirPerPengguna()
    {
        $latihan = PracticeAttempt::selectRaw('user_id, MAX(created_at) as waktu')
            ->groupBy('user_id')
            ->pluck('waktu', 'user_id');

        $kuis = QuizAttempt::selectRaw('user_id, MAX(created_at) as waktu')
            ->groupBy('user_id')
            ->pluck('waktu', 'user_id');

        return $latihan->keys()
            ->merge($kuis->keys())
            ->unique()
            ->mapWithKeys(function ($userId) use ($latihan, $kuis) {
                $waktu = collect([
                    $latihan[$userId] ?? null,
                    $kuis[$userId] ?? null,
                ])->filter()->map(fn ($w) => \Carbon\Carbon::parse($w));

                return [$userId => $waktu->max()];
            });
    }
}
