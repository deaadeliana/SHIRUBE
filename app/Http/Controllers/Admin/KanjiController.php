<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kanji;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KanjiController extends Controller
{
    // READ: daftar kanji per tingkat
    public function index(Request $request)
    {
        $level = $request->query('level', 'n5');

        abort_unless(array_key_exists($level, Kanji::LEVELS), 404);

        $kanjis = Kanji::level($level)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.kanji.index', [
            'level' => $level,
            'levels' => Kanji::LEVELS,
            'jumlahPerLevel' => Kanji::selectRaw('level, COUNT(*) as jumlah')
                ->groupBy('level')
                ->pluck('jumlah', 'level'),
            'kanjis' => $kanjis,
        ]);
    }

    // Formulir tambah
    public function create(Request $request)
    {
        $level = $request->query('level', 'n5');

        abort_unless(array_key_exists($level, Kanji::LEVELS), 404);

        $kanji = new Kanji([
            'level' => $level,
            'sort_order' => (Kanji::level($level)->max('sort_order') ?? 0) + 1,
        ]);

        return view('admin.kanji.form', compact('kanji'));
    }

    // CREATE
    public function store(Request $request)
    {
        $kanji = Kanji::create($this->validateData($request));

        return redirect()
            ->route('admin.kanji.index', ['level' => $kanji->level])
            ->with('success', 'Kanji berhasil ditambahkan.');
    }

    // Formulir edit
    public function edit(Kanji $kanji)
    {
        return view('admin.kanji.form', compact('kanji'));
    }

    // UPDATE
    public function update(Request $request, Kanji $kanji)
    {
        $kanji->update($this->validateData($request, $kanji));

        return redirect()
            ->route('admin.kanji.index', ['level' => $kanji->level])
            ->with('success', 'Kanji berhasil diperbarui.');
    }

    // DELETE
    public function destroy(Kanji $kanji)
    {
        $level = $kanji->level;

        $kanji->delete();

        return redirect()
            ->route('admin.kanji.index', ['level' => $level])
            ->with('success', 'Kanji berhasil dihapus.');
    }

    /**
     * Validasi untuk tambah dan edit.
     */
    private function validateData(Request $request, ?Kanji $kanji = null): array
    {
        return $request->validate([
            'character' => [
                'required',
                'string',
                'max:8',
                Rule::unique('kanjis', 'character')
                    ->ignore($kanji?->id),
            ],
            'onyomi' => ['nullable', 'string', 'max:255'],
            'kunyomi' => ['nullable', 'string', 'max:255'],
            'meaning' => ['required', 'string', 'max:255'],
            'level' => [
                'required',
                Rule::in(array_keys(Kanji::LEVELS)),
            ],
            'example' => ['nullable', 'string', 'max:255'],
            'example_reading' => ['nullable', 'string', 'max:255'],
            'example_meaning' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [
            'character.unique' => 'Kanji ini sudah ada di daftar.',
        ]);
    }
}
