<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Course;
use Illuminate\Http\Request;

class BookController extends Controller
{
    /**
     * Daftar bab dari satu buku.
     */
    public function show(Request $request, Course $course, Book $book)
    {
        abort_unless($course->is_available, 404);
        abort_unless($book->is_available, 404);

        $chapters = $book->chapters()
            ->orderBy('chapter_number')
            ->get();

        // Nilai terbaik pengguna untuk tiap bab, agar daftar bab
        // dapat menandai mana yang sudah dikerjakan.
        $nilaiTerbaik = $request->user()?->nilaiTerbaikPerBab()
            ?? collect();

        return view('book', compact(
            'course',
            'book',
            'chapters',
            'nilaiTerbaik'
        ));
    }
}
