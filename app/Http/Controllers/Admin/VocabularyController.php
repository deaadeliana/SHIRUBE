<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Vocabulary;
use Illuminate\Http\Request;

class VocabularyController extends Controller
{
    /**
     * Memastikan materi yang dibuka memang materi kosakata
     * dan berasal dari Minna no Nihongo.
     */
    private function pastikanMateriKosakata(Lesson $lesson): void
    {
        $lesson->loadMissing('chapter.book.course');

        abort_unless($lesson->type === 'vocabulary', 404);

        abort_unless(
            $lesson->chapter?->book?->course?->slug
                === 'minna-no-nihongo',
            404
        );
    }

    // READ: daftar kosakata pada satu materi
    public function index(Lesson $lesson)
    {
        $this->pastikanMateriKosakata($lesson);

        $vocabularies = $lesson->vocabularies()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.vocabularies.index', compact(
            'lesson',
            'vocabularies'
        ));
    }

    // CREATE: formulir tambah
    public function create(Lesson $lesson)
    {
        $this->pastikanMateriKosakata($lesson);

        $nextOrder = ($lesson->vocabularies()->max('sort_order') ?? 0) + 1;

        $vocabulary = new Vocabulary(['sort_order' => $nextOrder]);

        return view('admin.vocabularies.form', compact(
            'lesson',
            'vocabulary'
        ));
    }

    // CREATE: simpan data baru
    public function store(Request $request, Lesson $lesson)
    {
        $this->pastikanMateriKosakata($lesson);

        $lesson->vocabularies()->create(
            $this->validateData($request)
        );

        return redirect()
            ->route('admin.lessons.vocabularies.index', $lesson)
            ->with('success', 'Kosakata berhasil ditambahkan.');
    }

    // UPDATE: formulir edit
    public function edit(Lesson $lesson, Vocabulary $vocabulary)
    {
        $this->pastikanMateriKosakata($lesson);

        return view('admin.vocabularies.form', compact(
            'lesson',
            'vocabulary'
        ));
    }

    // UPDATE: simpan perubahan
    public function update(
        Request $request,
        Lesson $lesson,
        Vocabulary $vocabulary
    ) {
        $this->pastikanMateriKosakata($lesson);

        $vocabulary->update($this->validateData($request));

        return redirect()
            ->route('admin.lessons.vocabularies.index', $lesson)
            ->with('success', 'Kosakata berhasil diperbarui.');
    }

    // DELETE
    public function destroy(Lesson $lesson, Vocabulary $vocabulary)
    {
        $this->pastikanMateriKosakata($lesson);

        $vocabulary->delete();

        return redirect()
            ->route('admin.lessons.vocabularies.index', $lesson)
            ->with('success', 'Kosakata berhasil dihapus.');
    }

    // Validasi untuk tambah dan edit
    private function validateData(Request $request): array
    {
        return $request->validate([
            'japanese' => ['required', 'string', 'max:255'],
            'reading' => ['nullable', 'string', 'max:255'],
            'romaji' => ['nullable', 'string', 'max:255'],
            'meaning' => ['required', 'string', 'max:2000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);
    }
}
