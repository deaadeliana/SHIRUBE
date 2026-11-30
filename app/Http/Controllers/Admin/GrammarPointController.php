<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GrammarPoint;
use App\Models\Lesson;
use Illuminate\Http\Request;

class GrammarPointController extends Controller
{
    /**
     * Memastikan materi yang dibuka memang materi tata bahasa
     * dan berasal dari Minna no Nihongo.
     */
    private function pastikanMateriBunpou(Lesson $lesson): void
    {
        $lesson->loadMissing('chapter.book.course');

        abort_unless($lesson->type === 'grammar', 404);

        abort_unless(
            $lesson->chapter?->book?->course?->slug
                === 'minna-no-nihongo',
            404
        );
    }

    // READ
    public function index(Lesson $lesson)
    {
        $this->pastikanMateriBunpou($lesson);

        $grammarPoints = $lesson->grammarPoints()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.grammar-points.index', compact(
            'lesson',
            'grammarPoints'
        ));
    }

    // Formulir tambah
    public function create(Lesson $lesson)
    {
        $this->pastikanMateriBunpou($lesson);

        $nextOrder = ($lesson->grammarPoints()->max('sort_order') ?? 0) + 1;

        $grammarPoint = new GrammarPoint(['sort_order' => $nextOrder]);

        return view('admin.grammar-points.form', compact(
            'lesson',
            'grammarPoint'
        ));
    }

    // CREATE
    public function store(Request $request, Lesson $lesson)
    {
        $this->pastikanMateriBunpou($lesson);

        $lesson->grammarPoints()->create(
            $this->validateData($request)
        );

        return redirect()
            ->route('admin.lessons.grammar-points.index', $lesson)
            ->with('success', 'Pola tata bahasa berhasil ditambahkan.');
    }

    // Formulir edit
    public function edit(Lesson $lesson, GrammarPoint $grammarPoint)
    {
        $this->pastikanMateriBunpou($lesson);

        return view('admin.grammar-points.form', compact(
            'lesson',
            'grammarPoint'
        ));
    }

    // UPDATE
    public function update(
        Request $request,
        Lesson $lesson,
        GrammarPoint $grammarPoint
    ) {
        $this->pastikanMateriBunpou($lesson);

        $grammarPoint->update($this->validateData($request));

        return redirect()
            ->route('admin.lessons.grammar-points.index', $lesson)
            ->with('success', 'Pola tata bahasa berhasil diperbarui.');
    }

    // DELETE
    public function destroy(Lesson $lesson, GrammarPoint $grammarPoint)
    {
        $this->pastikanMateriBunpou($lesson);

        $grammarPoint->delete();

        return redirect()
            ->route('admin.lessons.grammar-points.index', $lesson)
            ->with('success', 'Pola tata bahasa berhasil dihapus.');
    }

    // Validasi input
    private function validateData(Request $request): array
    {
        return $request->validate([
            'pattern' => ['required', 'string', 'max:255'],
            'explanation' => ['required', 'string'],
            'example_japanese' => ['nullable', 'string'],
            'example_romaji' => ['nullable', 'string'],
            'example_meaning' => ['nullable', 'string'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);
    }
}
