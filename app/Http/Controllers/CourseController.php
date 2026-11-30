<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    /**
     * Daftar jalur pembelajaran yang sudah dibuka.
     *
     * Jalur yang masih kosong sengaja tidak ditampilkan supaya
     * tidak menjanjikan materi yang belum ada.
     */
    public function index()
    {
        $courses = Course::available()
            ->orderBy('sort_order')
            ->get();

        return view('materi', compact('courses'));
    }

    /**
     * Halaman satu jalur pembelajaran beserta daftar bukunya.
     */
    public function show(Request $request, Course $course)
    {
        abort_unless($course->is_available, 404);

        // Tingkat JLPT bukan jalur materi tersendiri, melainkan
        // halaman persiapan yang mengumpulkan bahan yang ada.
        if ($course->adalahJlpt()) {
            return app(JlptController::class)->show($request, $course);
        }

        if (! $course->isBookBased()) {
            return view('jalur', [
                'course' => $course,
                'daftar' => [
                    'Hiragana & Katakana',
                    'Kosakata',
                    'Kanji',
                    'Tata Bahasa',
                    'Membaca',
                    'Mendengarkan',
                ],
            ]);
        }

        $books = $course->books()
            ->withCount([
                'chapters',
                'chapters as available_chapters_count' => function ($query) {
                    $query->where('is_available', true);
                },
            ])
            ->orderBy('sort_order')
            ->orderBy('volume')
            ->get();

        return view('course', compact('course', 'books'));
    }
}
