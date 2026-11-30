<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Pengelolaan buku di dalam satu jalur. Untuk jalur JLPT,
 * "buku" berarti salah satu dari lima bagian ujian.
 */
class BookController extends Controller
{
    public function show(Book $book)
    {
        $book->load('course');

        $chapters = $book->chapters()
            ->withCount('lessons')
            ->orderBy('chapter_number')
            ->get();

        return view('admin.materials.book', [
            'book' => $book,
            'course' => $book->course,
            'chapters' => $chapters,
        ]);
    }

    public function create(Course $course)
    {
        $berikutnya = ($course->books()->max('volume') ?? 0) + 1;

        return view('admin.materials.book-form', [
            'course' => $course,
            'book' => new Book([
                'course_id' => $course->id,
                'volume' => $berikutnya,
                'sort_order' => $berikutnya,
                'is_available' => true,
            ]),
        ]);
    }

    public function store(Request $request, Course $course)
    {
        $book = $course->books()->create(
            $this->validateData($request, $course)
        );

        return redirect()
            ->route('admin.materials.books.show', $book)
            ->with('success', 'Buku "' . $book->title . '" dibuat.');
    }

    public function edit(Book $book)
    {
        $book->load('course');

        return view('admin.materials.book-form', [
            'course' => $book->course,
            'book' => $book,
        ]);
    }

    public function update(Request $request, Book $book)
    {
        $book->update($this->validateData($request, $book->course, $book));

        return redirect()
            ->route('admin.materials.books.show', $book)
            ->with('success', 'Buku diperbarui.');
    }

    public function destroy(Book $book)
    {
        $course = $book->course;

        DB::transaction(function () use ($book) {
            self::hapusIsiBuku($book);
            $book->delete();
        });

        return redirect()
            ->route('admin.materials.courses.show', $course)
            ->with('success', 'Buku beserta seluruh babnya dihapus.');
    }

    /**
     * Membuang semua bab dan isinya dari sebuah buku.
     * Dipakai juga saat menghapus satu jalur sekaligus.
     */
    public static function hapusIsiBuku(Book $book): void
    {
        foreach ($book->chapters as $chapter) {

            foreach ($chapter->lessons as $lesson) {
                ChapterController::hapusIsiMateri($lesson);
                $lesson->delete();
            }

            $chapter->delete();
        }
    }

    private function validateData(
        Request $request,
        Course $course,
        ?Book $book = null
    ): array {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('books', 'slug')
                    ->where('course_id', $course->id)
                    ->ignore($book?->id),
            ],
            'volume' => [
                'required',
                'integer',
                'min:1',
                'max:255',
                Rule::unique('books', 'volume')
                    ->where('course_id', $course->id)
                    ->ignore($book?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_available' => ['nullable', 'boolean'],
        ], [
            'slug.regex' => 'Slug hanya boleh huruf kecil, angka, '
                . 'dan tanda hubung.',
            'slug.unique' => 'Slug itu sudah dipakai buku lain '
                . 'pada jalur ini.',
            'volume.unique' => 'Nomor urut itu sudah dipakai buku lain '
                . 'pada jalur ini.',
        ]);

        $data['slug'] = Str::slug($data['slug']);

        return $data;
    }
}
