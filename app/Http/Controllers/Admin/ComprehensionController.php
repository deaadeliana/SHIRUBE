<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ComprehensionItem;
use App\Models\ComprehensionQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Pengelolaan bahan dokkai (bacaan) dan choukai (menyimak).
 * Keduanya berbentuk sama, hanya bahannya yang berbeda:
 * teks untuk dokkai, rekaman untuk choukai.
 */
class ComprehensionController extends Controller
{
    private const MAKS_AUDIO = 51200; // 50 MB

    public function index(string $tipe)
    {
        $this->pastikanTipe($tipe);

        $bahan = ComprehensionItem::tipe($tipe)
            ->withCount('questions')
            ->orderBy('level')
            ->orderBy('sort_order')
            ->get();

        return view('admin.bahan.index', [
            'tipe' => $tipe,
            'bahan' => $bahan,
            'label' => ComprehensionItem::TIPE[$tipe],
        ]);
    }

    public function create(string $tipe)
    {
        $this->pastikanTipe($tipe);

        return view('admin.bahan.form', [
            'tipe' => $tipe,
            'label' => ComprehensionItem::TIPE[$tipe],
            'item' => new ComprehensionItem([
                'type' => $tipe,
                'level' => 'n5',
                'sort_order' => 0,
            ]),
            'maksAudioMb' => (int) (self::MAKS_AUDIO / 1024),
        ]);
    }

    public function store(Request $request, string $tipe)
    {
        $this->pastikanTipe($tipe);

        $data = $this->validateItem($request, $tipe, wajibAudio: true);

        if ($tipe === 'choukai' && $request->hasFile('audio')) {
            $data += $this->simpanAudio($request);
        }

        $item = ComprehensionItem::create($data + ['type' => $tipe]);

        return redirect()
            ->route('admin.bahan.edit', [$tipe, $item])
            ->with('success', 'Bahan tersimpan. Sekarang tambahkan soalnya.');
    }

    public function edit(string $tipe, ComprehensionItem $item)
    {
        $this->pastikanTipe($tipe);
        $this->pastikanCocok($tipe, $item);

        return view('admin.bahan.form', [
            'tipe' => $tipe,
            'label' => ComprehensionItem::TIPE[$tipe],
            'item' => $item->load('questions'),
            'maksAudioMb' => (int) (self::MAKS_AUDIO / 1024),
        ]);
    }

    public function update(Request $request, string $tipe, ComprehensionItem $item)
    {
        $this->pastikanTipe($tipe);
        $this->pastikanCocok($tipe, $item);

        $data = $this->validateItem($request, $tipe, wajibAudio: false);

        if ($tipe === 'choukai' && $request->hasFile('audio')) {
            $lama = $item->audio_path;

            $data += $this->simpanAudio($request);

            if ($lama) {
                Storage::disk(ComprehensionItem::DISK)->delete($lama);
            }
        }

        $item->update($data);

        return redirect()
            ->route('admin.bahan.edit', [$tipe, $item])
            ->with('success', 'Bahan diperbarui.');
    }

    public function destroy(string $tipe, ComprehensionItem $item)
    {
        $this->pastikanTipe($tipe);
        $this->pastikanCocok($tipe, $item);

        $item->hapusBerkas();
        $item->delete();

        return redirect()
            ->route('admin.bahan.index', $tipe)
            ->with('success', 'Bahan beserta soalnya dihapus.');
    }

    /*
    |--------------------------------------------------------------
    | Soal
    |--------------------------------------------------------------
    */

    public function storeQuestion(
        Request $request,
        string $tipe,
        ComprehensionItem $item
    ) {
        $this->pastikanTipe($tipe);
        $this->pastikanCocok($tipe, $item);

        // Formulirnya menyediakan empat kolom, tetapi dua saja
        // sudah cukup. Kolom kosong dibuang dulu, lalu nomor
        // kuncinya digeser mengikuti posisi barunya.
        $terisi = array_filter(
            $request->input('pilihan', []),
            fn ($nilai) => filled($nilai)
        );

        $kunciAsli = (int) $request->input('answer_index', 0);
        $kunciBaru = array_search($kunciAsli, array_keys($terisi), true);

        $request->merge([
            'pilihan' => array_values($terisi),
            'answer_index' => $kunciBaru === false ? null : $kunciBaru,
        ]);

        $data = $request->validateWithBag('soal', [
            'question' => ['required', 'string', 'max:1000'],
            'pilihan' => ['required', 'array', 'min:2', 'max:5'],
            'pilihan.*' => ['required', 'string', 'max:255'],
            'answer_index' => ['required', 'integer', 'min:0', 'max:4'],
            'explanation' => ['nullable', 'string', 'max:1000'],
        ], [
            'pilihan.min' => 'Isi minimal dua pilihan jawaban.',
            'answer_index.required' => 'Kolom yang ditandai sebagai '
                . 'kunci jawaban masih kosong.',
        ]);

        $item->questions()->create([
            'question' => $data['question'],
            'options' => $data['pilihan'],
            'answer_index' => $data['answer_index'],
            'explanation' => $data['explanation'] ?? null,
            'sort_order' => ($item->questions()->max('sort_order') ?? 0) + 1,
        ]);

        return back()->with('success', 'Soal ditambahkan.');
    }

    public function destroyQuestion(
        string $tipe,
        ComprehensionItem $item,
        ComprehensionQuestion $question
    ) {
        $this->pastikanTipe($tipe);
        $this->pastikanCocok($tipe, $item);

        abort_unless($question->comprehension_item_id === $item->id, 404);

        $question->delete();

        return back()->with('success', 'Soal dihapus.');
    }

    public function toggle(string $tipe, ComprehensionItem $item)
    {
        $this->pastikanTipe($tipe);
        $this->pastikanCocok($tipe, $item);

        if (! $item->is_published && ! $this->layakTayang($item)) {
            return back()->withErrors([
                'tayang' => 'Bahan belum lengkap. Pastikan '
                    . ($item->adalahChoukai() ? 'rekaman' : 'teks bacaan')
                    . ' sudah ada dan minimal satu soal tersimpan.',
            ]);
        }

        $item->update(['is_published' => ! $item->is_published]);

        return back()->with(
            'success',
            $item->is_published
                ? 'Bahan sekarang dipakai di kuis.'
                : 'Bahan ditarik dari kuis.'
        );
    }

    /*
    |--------------------------------------------------------------
    | Pembantu
    |--------------------------------------------------------------
    */

    private function layakTayang(ComprehensionItem $item): bool
    {
        if ($item->questions()->count() === 0) {
            return false;
        }

        return $item->adalahChoukai()
            ? filled($item->audio_path)
            : filled($item->body);
    }

    private function pastikanTipe(string $tipe): void
    {
        abort_unless(
            array_key_exists($tipe, ComprehensionItem::TIPE),
            404
        );
    }

    private function pastikanCocok(string $tipe, ComprehensionItem $item): void
    {
        abort_unless($item->type === $tipe, 404);
    }

    private function simpanAudio(Request $request): array
    {
        $berkas = $request->file('audio');

        return [
            'audio_path' => $berkas->store('choukai', ComprehensionItem::DISK),
            'audio_name' => $berkas->getClientOriginalName(),
            'audio_size' => $berkas->getSize(),
            'audio_mime' => $berkas->getMimeType(),
        ];
    }

    private function validateItem(
        Request $request,
        string $tipe,
        bool $wajibAudio
    ): array {
        $aturan = [
            'title' => ['required', 'string', 'max:255'],
            'level' => [
                'required',
                Rule::in(array_keys(ComprehensionItem::LEVELS)),
            ],
            'transcript' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ];

        if ($tipe === 'dokkai') {
            $aturan['body'] = ['required', 'string', 'max:5000'];
        } else {
            $aturan['body'] = ['nullable', 'string', 'max:5000'];

            $aturan['audio'] = [
                $wajibAudio ? 'required' : 'nullable',
                'file',
                'mimes:' . implode(',', ComprehensionItem::EKSTENSI_AUDIO),
                'max:' . self::MAKS_AUDIO,
            ];
        }

        return $request->validate($aturan, [
            'body.required' => 'Teks bacaan harus diisi.',
            'audio.required' => 'Rekaman choukai harus diunggah.',
            'audio.mimes' => 'Rekaman harus berupa MP3, M4A, WAV, atau OGG.',
        ]);
    }
}
