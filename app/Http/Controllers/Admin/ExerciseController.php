<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exercise;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ExerciseController extends Controller
{
    /**
     * Memastikan materi yang dibuka memang materi latihan
     * dan berasal dari Minna no Nihongo.
     */
    private function pastikanMateriLatihan(Lesson $lesson): void
    {
        $lesson->loadMissing('chapter.book.course');

        abort_unless($lesson->type === 'practice', 404);

        abort_unless(
            $lesson->chapter?->book?->course?->slug
                === 'minna-no-nihongo',
            404
        );
    }

    // READ
    public function index(Lesson $lesson)
    {
        $this->pastikanMateriLatihan($lesson);

        $exercises = $lesson->exercises()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.exercises.index', compact(
            'lesson',
            'exercises'
        ));
    }

    // Formulir tambah
    public function create(Lesson $lesson)
    {
        $this->pastikanMateriLatihan($lesson);

        $nextOrder = ($lesson->exercises()->max('sort_order') ?? 0) + 1;

        $exercise = new Exercise([
            'type' => Exercise::TYPE_MULTIPLE_CHOICE,
            'sort_order' => $nextOrder,
        ]);

        return view('admin.exercises.form', compact(
            'lesson',
            'exercise'
        ));
    }

    // CREATE
    public function store(Request $request, Lesson $lesson)
    {
        $this->pastikanMateriLatihan($lesson);

        $lesson->exercises()->create(
            $this->validateData($request)
        );

        return redirect()
            ->route('admin.lessons.exercises.index', $lesson)
            ->with('success', 'Soal latihan berhasil ditambahkan.');
    }

    // Formulir edit
    public function edit(Lesson $lesson, Exercise $exercise)
    {
        $this->pastikanMateriLatihan($lesson);

        return view('admin.exercises.form', compact(
            'lesson',
            'exercise'
        ));
    }

    // UPDATE
    public function update(
        Request $request,
        Lesson $lesson,
        Exercise $exercise
    ) {
        $this->pastikanMateriLatihan($lesson);

        $exercise->update($this->validateData($request));

        return redirect()
            ->route('admin.lessons.exercises.index', $lesson)
            ->with('success', 'Soal latihan berhasil diperbarui.');
    }

    // DELETE
    public function destroy(Lesson $lesson, Exercise $exercise)
    {
        $this->pastikanMateriLatihan($lesson);

        $exercise->delete();

        return redirect()
            ->route('admin.lessons.exercises.index', $lesson)
            ->with('success', 'Soal latihan berhasil dihapus.');
    }

    /**
     * Validasi soal, menyesuaikan jenis soal yang dipilih.
     */
    private function validateData(Request $request): array
    {
        $validator = validator($request->all(), [
            'type' => [
                'required',
                Rule::in([
                    Exercise::TYPE_MULTIPLE_CHOICE,
                    Exercise::TYPE_SHORT_ANSWER,
                ]),
            ],
            'question' => ['required', 'string', 'max:2000'],

            'options' => [
                'nullable',
                'array',
                'max:5',
                Rule::requiredIf(
                    $request->input('type')
                        === Exercise::TYPE_MULTIPLE_CHOICE
                ),
            ],
            'options.*' => ['nullable', 'string', 'max:255'],

            'answer_index' => [
                'nullable',
                'integer',
                'min:0',
                Rule::requiredIf(
                    $request->input('type')
                        === Exercise::TYPE_MULTIPLE_CHOICE
                ),
            ],

            'answer_text' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf(
                    $request->input('type')
                        === Exercise::TYPE_SHORT_ANSWER
                ),
            ],

            'explanation' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [
            'options.required' => 'Pilihan jawaban wajib diisi.',
            'answer_index.required' => 'Kunci jawaban wajib dipilih.',
            'answer_text.required' => 'Kunci jawaban wajib diisi.',
        ]);

        $validator->after(function (Validator $validator) use ($request) {
            if (
                $request->input('type')
                !== Exercise::TYPE_MULTIPLE_CHOICE
            ) {
                return;
            }

            $pilihan = $this->bersihkanPilihan(
                $request->input('options', [])
            );

            if (count($pilihan) < 2) {
                $validator->errors()->add(
                    'options',
                    'Soal pilihan ganda membutuhkan minimal dua pilihan.'
                );
            }

            $kunci = $request->input('answer_index');

            if ($kunci !== null && ! array_key_exists((int) $kunci, $pilihan)) {
                $validator->errors()->add(
                    'answer_index',
                    'Kunci jawaban harus menunjuk pilihan yang terisi.'
                );
            }
        });

        $data = $validator->validate();

        if ($data['type'] === Exercise::TYPE_MULTIPLE_CHOICE) {
            $pilihan = $this->bersihkanPilihan($data['options'] ?? []);

            // Nomor kunci jawaban ikut digeser apabila ada
            // pilihan kosong yang dibuang di tengah daftar.
            $data['answer_index'] = (int) array_search(
                (int) $data['answer_index'],
                array_keys($pilihan),
                true
            );

            $data['options'] = array_values($pilihan);
            $data['answer_text'] = null;
        } else {
            $data['options'] = null;
            $data['answer_index'] = null;
        }

        return $data;
    }

    /**
     * Membuang pilihan jawaban yang dibiarkan kosong,
     * tanpa mengubah nomor urut pilihan lainnya.
     */
    private function bersihkanPilihan(array $options): array
    {
        $options = array_map(
            fn ($pilihan) => is_string($pilihan) ? trim($pilihan) : null,
            $options
        );

        return array_filter(
            $options,
            fn ($pilihan) => $pilihan !== null && $pilihan !== ''
        );
    }
}
