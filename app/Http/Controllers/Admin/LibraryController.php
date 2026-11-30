<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LibraryBook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LibraryController extends Controller
{
    /**
     * Batas ukuran berkas dalam kilobyte.
     */
    private const MAKS_BERKAS = 102400; // 100 MB
    private const MAKS_SAMPUL = 4096;   // 4 MB

    public function index()
    {
        $buku = LibraryBook::orderBy('sort_order')
            ->orderByDesc('created_at')
            ->get();

        return view('admin.pustaka.index', [
            'buku' => $buku,
            'jumlahTerbit' => $buku->where('is_published', true)->count(),
            'totalUkuran' => $buku->sum('file_size'),
        ]);
    }

    public function create()
    {
        return view('admin.pustaka.form', [
            'book' => new LibraryBook([
                'category' => 'tata-bahasa',
                'sort_order' => (LibraryBook::max('sort_order') ?? 0) + 1,
            ]),
            'maksBerkasMb' => (int) (self::MAKS_BERKAS / 1024),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request, wajibBerkas: true);

        $berkas = $request->file('berkas');

        $book = LibraryBook::create($data + [
            'file_path' => $berkas->store('pustaka', LibraryBook::DISK),
            'file_name' => $berkas->getClientOriginalName(),
            'file_size' => $berkas->getSize(),
            'file_mime' => $berkas->getMimeType(),
            'cover_path' => $this->simpanSampul($request),
        ]);

        return redirect()
            ->route('admin.pustaka.index')
            ->with('success', 'Buku "' . $book->title . '" berhasil diunggah.');
    }

    public function edit(LibraryBook $book)
    {
        return view('admin.pustaka.form', [
            'book' => $book,
            'maksBerkasMb' => (int) (self::MAKS_BERKAS / 1024),
        ]);
    }

    public function update(Request $request, LibraryBook $book)
    {
        $data = $this->validateData($request, wajibBerkas: false);

        // Berkas lama hanya diganti kalau ada unggahan baru
        if ($request->hasFile('berkas')) {
            $lama = $book->file_path;

            $berkas = $request->file('berkas');

            $data += [
                'file_path' => $berkas->store('pustaka', LibraryBook::DISK),
                'file_name' => $berkas->getClientOriginalName(),
                'file_size' => $berkas->getSize(),
                'file_mime' => $berkas->getMimeType(),
            ];

            Storage::disk(LibraryBook::DISK)->delete($lama);
        }

        if ($request->hasFile('sampul')) {
            if ($book->cover_path) {
                Storage::disk(LibraryBook::DISK)->delete($book->cover_path);
            }

            $data['cover_path'] = $this->simpanSampul($request);
        }

        $book->update($data);

        return redirect()
            ->route('admin.pustaka.index')
            ->with('success', 'Buku berhasil diperbarui.');
    }

    /**
     * Menerbitkan atau menyembunyikan buku dari rak pengguna.
     */
    public function toggle(LibraryBook $book)
    {
        $book->update(['is_published' => ! $book->is_published]);

        return back()->with(
            'success',
            $book->is_published
                ? 'Buku sekarang tampil di perpustakaan.'
                : 'Buku disembunyikan dari perpustakaan.'
        );
    }

    public function destroy(LibraryBook $book)
    {
        $book->hapusBerkas();
        $book->delete();

        return redirect()
            ->route('admin.pustaka.index')
            ->with('success', 'Buku dan berkasnya dihapus.');
    }

    /**
     * Menyimpan sampul bila diunggah.
     */
    private function simpanSampul(Request $request): ?string
    {
        return $request->hasFile('sampul')
            ? $request->file('sampul')->store('pustaka/sampul', LibraryBook::DISK)
            : null;
    }

    private function validateData(Request $request, bool $wajibBerkas): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => [
                'required',
                Rule::in(array_keys(LibraryBook::KATEGORI)),
            ],
            'level' => [
                'nullable',
                Rule::in(array_keys(LibraryBook::LEVELS)),
            ],
            'berkas' => [
                $wajibBerkas ? 'required' : 'nullable',
                'file',
                'mimes:' . implode(',', LibraryBook::EKSTENSI),
                'max:' . self::MAKS_BERKAS,
            ],
            'sampul' => [
                'nullable',
                'image',
                'max:' . self::MAKS_SAMPUL,
            ],
            'is_published' => ['nullable', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [
            'berkas.mimes' => 'Berkas buku harus berupa PDF atau EPUB.',
            'berkas.max' => 'Ukuran berkas paling besar '
                . (int) (self::MAKS_BERKAS / 1024) . ' MB.',
            'sampul.image' => 'Sampul harus berupa gambar.',
        ]);
    }
}
