<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Chapter;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Pengelolaan bab di dalam satu buku.
 */
class ChapterController extends Controller
{
    public function create(Book $book)
    {
        $berikutnya = ($book->chapters()->max('chapter_number') ?? 0) + 1;

        return view('admin.materials.chapter-form', [
            'book' => $book->load('course'),
            'chapter' => new Chapter([
                'book_id' => $book->id,
                'chapter_number' => $berikutnya,
                'sort_order' => $berikutnya,
                'is_available' => false,
            ]),
        ]);
    }

    public function store(Request $request, Book $book)
    {
        $data = $this->validateData($request, $book);

        $chapter = $book->chapters()->create($data);

        // Tiga jenis materi langsung disiapkan supaya pengelola
        // bisa mengisi kosakata, tata bahasa, dan latihan tanpa
        // harus membuatnya satu per satu.
        if ($request->boolean('siapkan_materi')) {
            $this->siapkanMateri($chapter);
        }

        return redirect()
            ->route('admin.materials.show', $chapter->id)
            ->with('success', 'Bab "' . $chapter->title . '" dibuat.');
    }

    public function edit(Chapter $chapter)
    {
        $chapter->load('book.course');

        return view('admin.materials.chapter-form', [
            'book' => $chapter->book,
            'chapter' => $chapter,
        ]);
    }

    public function update(Request $request, Chapter $chapter)
    {
        $chapter->load('book');

        $chapter->update(
            $this->validateData($request, $chapter->book, $chapter)
        );

        return redirect()
            ->route('admin.materials.show', $chapter->id)
            ->with('success', 'Bab diperbarui.');
    }

    public function destroy(Chapter $chapter)
    {
        $book = $chapter->book;

        DB::transaction(function () use ($chapter) {

            foreach ($chapter->lessons as $lesson) {
                self::hapusIsiMateri($lesson);
                $lesson->delete();
            }

            $chapter->delete();
        });

        return redirect()
            ->route('admin.materials.books.show', $book)
            ->with('success', 'Bab beserta materinya dihapus.');
    }

    /**
     * Membuang kosakata, tata bahasa, dan soal milik satu materi.
     */
    public static function hapusIsiMateri(Lesson $lesson): void
    {
        $lesson->vocabularies()->delete();
        $lesson->grammarPoints()->delete();
        $lesson->exercises()->delete();
    }

    /**
     * Membuat ketiga jenis materi kosong untuk sebuah bab.
     */
    private function siapkanMateri(Chapter $chapter): void
    {
        $urutan = 0;

        foreach (Lesson::TYPES as $type => $label) {

            $urutan++;

            $judul = $label . ' Bab ' . $chapter->chapter_number;

            Lesson::create([
                'course_id' => $chapter->book->course_id,
                'chapter_id' => $chapter->id,
                'title' => $judul,
                'slug' => Str::slug(
                    $judul . '-' . $chapter->book->slug
                        . '-' . $chapter->id
                ),
                'type' => $type,
                'content' => null,
                'sort_order' => $urutan,
                'is_published' => true,
            ]);
        }
    }

    private function validateData(
        Request $request,
        Book $book,
        ?Chapter $chapter = null
    ): array {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('chapters', 'slug')
                    ->where('book_id', $book->id)
                    ->ignore($chapter?->id),
            ],
            'chapter_number' => [
                'required',
                'integer',
                'min:1',
                'max:999',
                Rule::unique('chapters', 'chapter_number')
                    ->where('book_id', $book->id)
                    ->ignore($chapter?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_available' => ['nullable', 'boolean'],
        ], [
            'slug.regex' => 'Slug hanya boleh huruf kecil, angka, '
                . 'dan tanda hubung.',
            'slug.unique' => 'Slug itu sudah dipakai bab lain '
                . 'pada buku ini.',
            'chapter_number.unique' => 'Nomor bab itu sudah dipakai '
                . 'pada buku ini.',
        ]);

        $data['slug'] = Str::slug($data['slug']);

        return $data;
    }
}
