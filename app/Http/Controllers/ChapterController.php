<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Chapter;
use App\Models\Course;

class ChapterController extends Controller
{
    /**
     * Halaman materi satu bab: kosakata, tata bahasa, dan latihan.
     */
    public function show(Course $course, Book $book, Chapter $chapter)
    {
        abort_unless($course->is_available, 404);
        abort_unless($book->is_available, 404);
        abort_unless($chapter->is_available, 404);

        $chapter->load([
            'lessons' => function ($query) {
                $query->where('is_published', true)
                    ->orderBy('sort_order');
            },
            'lessons.vocabularies' => function ($query) {
                $query->orderBy('sort_order')->orderBy('id');
            },
            'lessons.grammarPoints' => function ($query) {
                $query->orderBy('sort_order')->orderBy('id');
            },
            'lessons.exercises' => function ($query) {
                $query->orderBy('sort_order')->orderBy('id');
            },
        ]);

        $vocabularies = $chapter->lessonOfType('vocabulary')
            ?->vocabularies ?? collect();

        $grammarPoints = $chapter->lessonOfType('grammar')
            ?->grammarPoints ?? collect();

        $exercises = $chapter->lessonOfType('practice')
            ?->exercises ?? collect();

        return view('chapter', [
            'course' => $course,
            'book' => $book,
            'chapter' => $chapter,
            'vocabularies' => $vocabularies,
            'grammarPoints' => $grammarPoints,
            'exercises' => $exercises,
            'previousChapter' => $chapter->previousChapter(),
            'nextChapter' => $chapter->nextChapter(),
        ]);
    }
}
