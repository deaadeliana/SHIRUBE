<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\PracticeAttempt;
use Illuminate\Http\Request;

class PracticeController extends Controller
{
    /**
     * Memeriksa jawaban latihan satu bab.
     *
     * Kunci jawaban tidak pernah dikirim ke halaman,
     * pemeriksaan dilakukan sepenuhnya di sisi server.
     */
    public function check(
        Request $request,
        Course $course,
        Book $book,
        Chapter $chapter
    ) {
        abort_unless($course->is_available, 404);
        abort_unless($book->is_available, 404);
        abort_unless($chapter->is_available, 404);

        $lesson = $chapter->lessons()
            ->published()
            ->where('type', 'practice')
            ->first();

        abort_if($lesson === null, 404);

        $request->validate([
            'jawaban' => ['nullable', 'array'],
            'jawaban.*' => ['nullable', 'string', 'max:255'],
        ]);

        $jawaban = $request->input('jawaban', []);

        $exercises = $lesson->exercises()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $detail = [];
        $benar = 0;

        foreach ($exercises as $exercise) {
            $dijawab = $jawaban[$exercise->id] ?? null;
            $tepat = $exercise->isCorrect($dijawab);

            if ($tepat) {
                $benar++;
            }

            $detail[$exercise->id] = [
                'tepat' => $tepat,
                'jawaban_peserta' => $dijawab,
                'kunci' => $exercise->correctAnswer(),
                'penjelasan' => $exercise->explanation,
            ];
        }

        $total = $exercises->count();

        $nilai = $total > 0
            ? (int) round($benar / $total * 100)
            : 0;

        $hasil = [
            'benar' => $benar,
            'total' => $total,
            'nilai' => $nilai,
            'detail' => $detail,
        ];

        // Riwayat hanya dicatat untuk pengguna yang sudah masuk.
        // Pengunjung tetap dapat mengerjakan latihan.
        if ($request->user() !== null && $total > 0) {
            $percobaan = PracticeAttempt::create([
                'user_id' => $request->user()->id,
                'chapter_id' => $chapter->id,
                'total' => $total,
                'benar' => $benar,
                'nilai' => $nilai,
            ]);

            $hasil['tersimpan'] = true;

            $hasil['nilai_terbaik'] = (int) PracticeAttempt::where(
                'user_id',
                $request->user()->id
            )
                ->where('chapter_id', $chapter->id)
                ->max('nilai');

            $hasil['rekor_baru'] = $hasil['nilai_terbaik'] === $nilai
                && PracticeAttempt::where('user_id', $request->user()->id)
                    ->where('chapter_id', $chapter->id)
                    ->where('id', '<', $percobaan->id)
                    ->where('nilai', '>=', $nilai)
                    ->doesntExist();
        }

        return redirect()
            ->route('materi.chapter', [
                'course' => $course,
                'book' => $book,
                'chapter' => $chapter,
            ])
            ->withInput()
            ->with('hasilLatihan', $hasil)
            ->withFragment('latihan');
    }
}
