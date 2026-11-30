<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MaterialController extends Controller
{
    /**
     * Daftar seluruh jalur pembelajaran.
     */
    public function index()
    {
        $courses = Course::withCount('books')
            ->orderBy('sort_order')
            ->get();

        // Jumlah bab per jalur, dihitung sekali lalu dipasangkan
        $jumlahBab = DB::table('chapters')
            ->join('books', 'books.id', '=', 'chapters.book_id')
            ->selectRaw('books.course_id, COUNT(*) as jumlah')
            ->groupBy('books.course_id')
            ->pluck('jumlah', 'course_id');

        return view('admin.materials.index', [
            'courses' => $courses,
            'jumlahBab' => $jumlahBab,
        ]);
    }

    /**
     * Menampilkan detail satu bab beserta materi di dalamnya.
     */
    public function show(Chapter $chapter)
    {
        $chapter->load('book.course');

        $lessons = $chapter->lessons()
            ->withCount([
                'vocabularies',
                'grammarPoints',
                'exercises',
            ])
            ->orderBy('sort_order')
            ->get();

        // Jenis materi yang belum dibuat untuk bab ini
        $jenisBelumAda = collect(Lesson::TYPES)
            ->reject(fn ($label, $type) => $lessons->contains('type', $type));

        return view('admin.materials.show', [
            'chapter' => $chapter,
            'lessons' => $lessons,
            'jenisBelumAda' => $jenisBelumAda,
            'jumlahMateri' => $lessons->count(),
            'jumlahKosakata' => $lessons->sum('vocabularies_count'),
            'jumlahBunpou' => $lessons->sum('grammar_points_count'),
            'jumlahLatihan' => $lessons->sum('exercises_count'),
        ]);
    }

    /**
     * Membuat materi baru (kosakata, tata bahasa, atau latihan)
     * untuk bab yang sedang dibuka.
     */
    public function storeLesson(Request $request, Chapter $chapter)
    {
        $chapter->load('book.course');

        $data = $request->validate([
            'type' => [
                'required',
                'string',
                'in:' . implode(',', array_keys(Lesson::TYPES)),
            ],
        ]);

        $type = $data['type'];

        // Satu bab hanya memiliki satu materi untuk tiap jenis
        $sudahAda = $chapter->lessons()
            ->where('type', $type)
            ->exists();

        if ($sudahAda) {
            return redirect()
                ->route('admin.materials.show', $chapter->id)
                ->with(
                    'success',
                    'Materi ' . Lesson::TYPES[$type]
                        . ' untuk bab ini sudah ada.'
                );
        }

        $judul = Lesson::TYPES[$type]
            . ' Bab ' . $chapter->chapter_number;

        $urutan = array_search($type, array_keys(Lesson::TYPES)) + 1;

        Lesson::create([
            'course_id' => $chapter->book->course_id,
            'chapter_id' => $chapter->id,
            'title' => $judul,

            // Slug lesson unik per jalur, jadi diberi pembeda
            // dari buku dan bab asalnya.
            'slug' => Str::slug(
                $judul . '-' . $chapter->book->slug . '-' . $chapter->id
            ),
            'type' => $type,
            'content' => null,
            'sort_order' => $urutan,
            'is_published' => true,
        ]);

        return redirect()
            ->route('admin.materials.show', $chapter->id)
            ->with('success', 'Materi ' . $judul . ' berhasil dibuat.');
    }

    /**
     * Mengubah judul, pengantar, dan status satu materi.
     */
    public function updateLesson(Request $request, Lesson $lesson)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $lesson->update($data);

        return redirect()
            ->route('admin.materials.show', $lesson->chapter_id)
            ->with('success', 'Materi diperbarui.');
    }

    /**
     * Menghapus satu materi beserta isinya.
     */
    public function destroyLesson(Lesson $lesson)
    {
        $babId = $lesson->chapter_id;

        DB::transaction(function () use ($lesson) {
            ChapterController::hapusIsiMateri($lesson);
            $lesson->delete();
        });

        return redirect()
            ->route('admin.materials.show', $babId)
            ->with('success', 'Materi beserta isinya dihapus.');
    }

    /**
     * Membuka atau menutup bab untuk pengunjung.
     */
    public function toggleStatus(Chapter $chapter)
    {
        $chapter->update([
            'is_available' => ! $chapter->is_available,
        ]);

        return redirect()
            ->route('admin.materials.show', $chapter->id)
            ->with(
                'success',
                $chapter->is_available
                    ? 'Bab sudah dapat diakses pengunjung.'
                    : 'Bab disembunyikan dari pengunjung.'
            );
    }
}
