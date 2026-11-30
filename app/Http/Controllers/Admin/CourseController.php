<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Pengelolaan jalur pembelajaran: Minna no Nihongo,
 * JLPT N5–N1, atau jalur lain yang dibuat pengelola.
 */
class CourseController extends Controller
{
    public function show(Course $course)
    {
        $books = $course->books()
            ->withCount([
                'chapters',
                'chapters as bab_terbuka_count' => fn ($q) => $q
                    ->where('is_available', true),
            ])
            ->orderBy('sort_order')
            ->orderBy('volume')
            ->get();

        return view('admin.materials.course', [
            'course' => $course,
            'books' => $books,
        ]);
    }

    public function create()
    {
        return view('admin.materials.course-form', [
            'course' => new Course([
                'category' => 'book',
                'is_available' => true,
                'sort_order' => (Course::max('sort_order') ?? 0) + 1,
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $course = Course::create($this->validateData($request));

        return redirect()
            ->route('admin.materials.courses.show', $course)
            ->with('success', 'Jalur "' . $course->name . '" dibuat.');
    }

    public function edit(Course $course)
    {
        return view('admin.materials.course-form', compact('course'));
    }

    public function update(Request $request, Course $course)
    {
        $course->update($this->validateData($request, $course));

        return redirect()
            ->route('admin.materials.courses.show', $course)
            ->with('success', 'Jalur diperbarui.');
    }

    /**
     * Menghapus jalur beserta seluruh isinya.
     *
     * Kunci asingnya memakai restrictOnDelete, jadi urutan
     * penghapusan diatur sendiri dari isi paling dalam.
     */
    public function destroy(Course $course)
    {
        DB::transaction(function () use ($course) {

            foreach ($course->books as $book) {
                BookController::hapusIsiBuku($book);
                $book->delete();
            }

            // Materi yang tidak terikat bab mana pun
            $course->lessons()->each(
                fn ($lesson) => ChapterController::hapusIsiMateri($lesson)
            );

            $course->lessons()->delete();

            $course->delete();
        });

        return redirect()
            ->route('admin.materials.index')
            ->with('success', 'Jalur beserta seluruh isinya dihapus.');
    }

    private function validateData(Request $request, ?Course $course = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('courses', 'slug')->ignore($course?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['required', Rule::in(['book', 'level'])],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_available' => ['nullable', 'boolean'],
        ], [
            'slug.regex' => 'Slug hanya boleh huruf kecil, angka, '
                . 'dan tanda hubung.',
        ]);

        $data['slug'] = Str::slug($data['slug']);

        return $data;
    }

}
