<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Exercise;
use App\Models\GrammarPoint;
use App\Models\Lesson;
use App\Models\Vocabulary;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChapterContentSeeder extends Seeder
{
    /**
     * Mengisi kosakata, tata bahasa, dan latihan untuk
     * bab-bab Minna no Nihongo I yang sudah disiapkan.
     */
    /**
     * Berkas data untuk tiap jilid buku.
     */
    private const SUMBER = [
        1 => 'seeders/data/minna-buku1.php',
        2 => 'seeders/data/minna-buku2.php',
    ];

    public function run(): void
    {
        $course = Course::where('slug', 'minna-no-nihongo')
            ->firstOrFail();

        foreach (self::SUMBER as $volume => $berkas) {

            $jalur = database_path($berkas);

            if (! file_exists($jalur)) {
                $this->command?->warn(
                    "Data Buku {$volume} belum ada, dilewati."
                );

                continue;
            }

            $this->isiBuku($course, $volume, require $jalur);
        }
    }

    /**
     * Mengisi seluruh bab pada satu jilid buku.
     */
    /**
     * Tingkat JLPT yang kira-kira setara dengan tiap jilid.
     * Dipakai agar kuis dapat menyaring kosakata per level
     * tanpa menggandakan datanya.
     */
    private const LEVEL_BUKU = [
        1 => 'n5',
        2 => 'n4',
    ];

    private function isiBuku(Course $course, int $volume, array $isi): void
    {
        $book = Book::where('course_id', $course->id)
            ->where('volume', $volume)
            ->firstOrFail();

        $level = self::LEVEL_BUKU[$volume] ?? null;

        foreach ($isi as $nomorBab => $materi) {

            $chapter = Chapter::where('book_id', $book->id)
                ->where('chapter_number', $nomorBab)
                ->first();

            if ($chapter === null) {
                $this->command?->warn(
                    "Bab {$nomorBab} belum ada, dilewati."
                );

                continue;
            }

            DB::transaction(function () use (
                $course,
                $chapter,
                $materi,
                $nomorBab,
                $level
            ) {
                $this->isiKosakata(
                    $course,
                    $chapter,
                    $nomorBab,
                    $materi['kosakata'] ?? [],
                    $level
                );

                $this->isiBunpou(
                    $course,
                    $chapter,
                    $nomorBab,
                    $materi['bunpou'] ?? []
                );

                $this->isiLatihan(
                    $course,
                    $chapter,
                    $nomorBab,
                    $materi['latihan'] ?? []
                );
            });
        }
    }

    /**
     * Membuat atau mengambil satu materi pada sebuah bab.
     */
    private function ambilLesson(
        Course $course,
        Chapter $chapter,
        string $type,
        int $nomorBab,
        int $urutan
    ): Lesson {
        $judul = Lesson::TYPES[$type] . ' Bab ' . $nomorBab;

        $slugAwal = [
            'vocabulary' => 'kosakata',
            'grammar' => 'tata-bahasa',
            'practice' => 'latihan',
        ][$type];

        return Lesson::updateOrCreate(
            [
                'course_id' => $course->id,
                'slug' => $slugAwal . '-bab-' . $nomorBab,
            ],
            [
                'chapter_id' => $chapter->id,
                'title' => $judul,
                'type' => $type,
                'sort_order' => $urutan,
                'is_published' => true,
            ]
        );
    }

    private function isiKosakata(
        Course $course,
        Chapter $chapter,
        int $nomorBab,
        array $daftar,
        ?string $level = null
    ): void {
        if ($daftar === []) {
            return;
        }

        $lesson = $this->ambilLesson(
            $course,
            $chapter,
            'vocabulary',
            $nomorBab,
            1
        );

        $lesson->update([
            'content' => 'Kosakata yang dipakai pada Bab '
                . $nomorBab . '.',
        ]);

        foreach ($daftar as $index => $kata) {
            Vocabulary::updateOrCreate(
                [
                    'lesson_id' => $lesson->id,
                    'sort_order' => $index + 1,
                ],
                [
                    'japanese' => $kata[0],
                    'reading' => $kata[1],
                    'romaji' => $kata[2],
                    'meaning' => $kata[3],
                    'level' => $level,
                ]
            );
        }

        // Menghapus sisa data lama bila daftar dipersingkat
        $lesson->vocabularies()
            ->where('sort_order', '>', count($daftar))
            ->delete();
    }

    private function isiBunpou(
        Course $course,
        Chapter $chapter,
        int $nomorBab,
        array $daftar
    ): void {
        if ($daftar === []) {
            return;
        }

        $lesson = $this->ambilLesson(
            $course,
            $chapter,
            'grammar',
            $nomorBab,
            2
        );

        $lesson->update([
            'content' => 'Pola kalimat yang dipelajari pada Bab '
                . $nomorBab . '.',
        ]);

        foreach ($daftar as $index => $pola) {
            GrammarPoint::updateOrCreate(
                [
                    'lesson_id' => $lesson->id,
                    'sort_order' => $index + 1,
                ],
                [
                    'pattern' => $pola[0],
                    'explanation' => $pola[1],
                    'example_japanese' => $pola[2],
                    'example_romaji' => $pola[3],
                    'example_meaning' => $pola[4],
                ]
            );
        }

        $lesson->grammarPoints()
            ->where('sort_order', '>', count($daftar))
            ->delete();
    }

    private function isiLatihan(
        Course $course,
        Chapter $chapter,
        int $nomorBab,
        array $daftar
    ): void {
        if ($daftar === []) {
            return;
        }

        $lesson = $this->ambilLesson(
            $course,
            $chapter,
            'practice',
            $nomorBab,
            3
        );

        $lesson->update([
            'content' => 'Latihan mandiri untuk Bab '
                . $nomorBab . '.',
        ]);

        foreach ($daftar as $index => $soal) {
            Exercise::updateOrCreate(
                [
                    'lesson_id' => $lesson->id,
                    'sort_order' => $index + 1,
                ],
                [
                    'type' => $soal['type'],
                    'question' => $soal['question'],
                    'options' => $soal['options'] ?? null,
                    'answer_index' => $soal['answer_index'] ?? null,
                    'answer_text' => $soal['answer_text'] ?? null,
                    'explanation' => $soal['explanation'] ?? null,
                ]
            );
        }

        $lesson->exercises()
            ->where('sort_order', '>', count($daftar))
            ->delete();
    }
}
