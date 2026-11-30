<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JlptQuestion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Pengelolaan bank soal JLPT.
 */
class JlptQuestionController extends Controller
{
    public function index(Request $request)
    {
        $level = $this->pastikanLevel($request->query('level', 'n5'));
        $bagian = $request->query('bagian');

        $soal = JlptQuestion::where('level', $level)
            ->when(
                array_key_exists((string) $bagian, JlptQuestion::BAGIAN),
                fn ($q) => $q->where('bagian', $bagian)
            )
            ->orderBy('bagian')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // Jumlah soal tiap bagian pada tingkat ini
        $jumlah = JlptQuestion::where('level', $level)
            ->selectRaw('bagian, COUNT(*) as n')
            ->groupBy('bagian')
            ->pluck('n', 'bagian');

        return view('admin.bank.index', [
            'soal' => $soal,
            'level' => $level,
            'bagian' => $bagian,
            'jumlah' => $jumlah,
            'jumlahTotal' => JlptQuestion::selectRaw('level, COUNT(*) as n')
                ->groupBy('level')
                ->pluck('n', 'level'),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.bank.form', [
            'item' => new JlptQuestion([
                'level' => $this->pastikanLevel($request->query('level', 'n5')),
                'bagian' => array_key_exists(
                    (string) $request->query('bagian'),
                    JlptQuestion::BAGIAN
                )
                    ? $request->query('bagian')
                    : 'bunpou',
                'is_published' => true,
                'sort_order' => 0,
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        $item = JlptQuestion::create($data);

        // Menambah banyak soal berturut-turut lebih enak kalau
        // formulirnya langsung terbuka lagi pada bagian yang sama.
        if ($request->boolean('lagi')) {
            return redirect()
                ->route('admin.bank.create', [
                    'level' => $item->level,
                    'bagian' => $item->bagian,
                ])
                ->with('success', 'Soal tersimpan. Silakan tambah lagi.');
        }

        return redirect()
            ->route('admin.bank.index', [
                'level' => $item->level,
                'bagian' => $item->bagian,
            ])
            ->with('success', 'Soal tersimpan.');
    }

    public function edit(JlptQuestion $soal)
    {
        return view('admin.bank.form', ['item' => $soal]);
    }

    public function update(Request $request, JlptQuestion $soal)
    {
        $soal->update($this->validateData($request));

        return redirect()
            ->route('admin.bank.index', [
                'level' => $soal->level,
                'bagian' => $soal->bagian,
            ])
            ->with('success', 'Soal diperbarui.');
    }

    public function destroy(JlptQuestion $soal)
    {
        $level = $soal->level;
        $bagian = $soal->bagian;

        $soal->delete();

        return redirect()
            ->route('admin.bank.index', [
                'level' => $level,
                'bagian' => $bagian,
            ])
            ->with('success', 'Soal dihapus.');
    }

    public function toggle(JlptQuestion $soal)
    {
        $soal->update(['is_published' => ! $soal->is_published]);

        return back()->with(
            'success',
            $soal->is_published
                ? 'Soal dipakai lagi di kuis.'
                : 'Soal ditarik dari kuis.'
        );
    }

    /**
     * Formulir tempel banyak soal sekaligus.
     */
    public function imporForm(Request $request)
    {
        return view('admin.bank.impor', [
            'level' => $this->pastikanLevel($request->query('level', 'n5')),
            'bagian' => array_key_exists(
                (string) $request->query('bagian'),
                JlptQuestion::BAGIAN
            )
                ? $request->query('bagian')
                : 'bunpou',
        ]);
    }

    /**
     * Membaca soal yang ditempel lalu menyimpannya sekaligus.
     */
    public function impor(Request $request)
    {
        $data = $request->validate([
            'level' => ['required', Rule::in(array_keys(JlptQuestion::LEVELS))],
            'bagian' => ['required', Rule::in(array_keys(JlptQuestion::BAGIAN))],
            'teks' => ['required', 'string', 'max:60000'],
        ]);

        [$soal, $galat] = $this->baca($data['teks']);

        if ($galat !== []) {
            return back()
                ->withInput()
                ->withErrors(['teks' => implode(' ', $galat)]);
        }

        $urutan = JlptQuestion::where('level', $data['level'])
            ->where('bagian', $data['bagian'])
            ->max('sort_order') ?? 0;

        foreach ($soal as $butir) {
            $urutan++;

            JlptQuestion::create($butir + [
                'level' => $data['level'],
                'bagian' => $data['bagian'],
                'is_published' => true,
                'sort_order' => $urutan,
            ]);
        }

        return redirect()
            ->route('admin.bank.index', [
                'level' => $data['level'],
                'bagian' => $data['bagian'],
            ])
            ->with('success', count($soal) . ' soal berhasil diimpor.');
    }

    /**
     * Membaca teks tempelan menjadi daftar soal.
     *
     * Satu soal dipisahkan baris kosong. Di dalamnya:
     * baris pertama pertanyaan, baris berikutnya pilihan
     * (jawaban benar diawali *), baris berawalan # jadi
     * penjelasan, dan baris berawalan > jadi instruksi.
     *
     * @return array{0: array<int, array>, 1: array<int, string>}
     */
    private function baca(string $teks): array
    {
        $blok = preg_split(
            '/\R\s*\R/u',
            trim(str_replace("\r\n", "\n", $teks))
        );

        $soal = [];
        $galat = [];

        foreach ($blok as $nomor => $isi) {

            $baris = array_values(array_filter(
                array_map('trim', explode("\n", $isi)),
                fn ($b) => $b !== ''
            ));

            if ($baris === []) {
                continue;
            }

            $urut = $nomor + 1;

            $instruksi = null;
            $penjelasan = null;
            $pertanyaan = null;
            $pilihan = [];
            $kunci = null;

            foreach ($baris as $b) {

                if (str_starts_with($b, '>')) {
                    $instruksi = trim(substr($b, 1));
                    continue;
                }

                if (str_starts_with($b, '#')) {
                    $penjelasan = trim(substr($b, 1));
                    continue;
                }

                if ($pertanyaan === null) {
                    $pertanyaan = $b;
                    continue;
                }

                if (str_starts_with($b, '*')) {
                    $kunci = count($pilihan);
                    $b = trim(substr($b, 1));
                }

                $pilihan[] = $b;
            }

            if ($pertanyaan === null || count($pilihan) < 2) {
                $galat[] = "Soal {$urut}: perlu satu pertanyaan dan "
                    . 'minimal dua pilihan.';

                continue;
            }

            if ($kunci === null) {
                $galat[] = "Soal {$urut}: belum ada jawaban benar "
                    . 'yang ditandai dengan *.';

                continue;
            }

            if (count($pilihan) > 5) {
                $galat[] = "Soal {$urut}: paling banyak lima pilihan.";

                continue;
            }

            $soal[] = [
                'instruksi' => $instruksi,
                'question' => $pertanyaan,
                'options' => $pilihan,
                'answer_index' => $kunci,
                'explanation' => $penjelasan,
            ];
        }

        if ($soal === [] && $galat === []) {
            $galat[] = 'Tidak ada soal yang terbaca.';
        }

        return [$soal, $galat];
    }

    private function pastikanLevel(string $level): string
    {
        abort_unless(
            array_key_exists($level, JlptQuestion::LEVELS),
            404
        );

        return $level;
    }

    private function validateData(Request $request): array
    {
        // Kolom pilihan yang dibiarkan kosong dibuang dulu, lalu
        // nomor kuncinya digeser mengikuti posisi barunya.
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

        $data = $request->validate([
            'level' => ['required', Rule::in(array_keys(JlptQuestion::LEVELS))],
            'bagian' => ['required', Rule::in(array_keys(JlptQuestion::BAGIAN))],
            'instruksi' => ['nullable', 'string', 'max:255'],
            'question' => ['required', 'string', 'max:1000'],
            'pilihan' => ['required', 'array', 'min:2', 'max:5'],
            'pilihan.*' => ['required', 'string', 'max:255'],
            'answer_index' => ['required', 'integer', 'min:0', 'max:4'],
            'explanation' => ['nullable', 'string', 'max:1000'],
            'is_published' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [
            'pilihan.min' => 'Isi minimal dua pilihan jawaban.',
            'answer_index.required' => 'Kolom yang ditandai sebagai '
                . 'kunci jawaban masih kosong.',
        ]);

        $data['options'] = $data['pilihan'];

        unset($data['pilihan']);

        return $data;
    }
}
