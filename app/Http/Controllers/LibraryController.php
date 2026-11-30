<?php

namespace App\Http\Controllers;

use App\Models\LibraryBook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LibraryController extends Controller
{
    /**
     * Rak buku: hanya yang sudah diterbitkan pengelola.
     */
    public function index(Request $request)
    {
        $kategori = $request->query('kategori');

        $semua = LibraryBook::published()
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->get();

        $buku = array_key_exists((string) $kategori, LibraryBook::KATEGORI)
            ? $semua->where('category', $kategori)->values()
            : $semua;

        return view('pustaka', [
            'buku' => $buku,
            'kategori' => $kategori,
            'daftarKategori' => LibraryBook::KATEGORI,
            'jumlahPerKategori' => $semua->countBy('category'),
            'totalBuku' => $semua->count(),
        ]);
    }

    /**
     * Membuka buku di peramban. Buku hanya untuk dibaca,
     * jadi tidak ada jalur unduhan.
     */
    public function read(LibraryBook $book): StreamedResponse
    {
        return $this->kirim($book, 'inline');
    }

    /**
     * Menampilkan sampul buku.
     */
    public function cover(LibraryBook $book): StreamedResponse
    {
        abort_unless($book->is_published, 404);
        abort_if($book->cover_path === null, 404);

        $disk = Storage::disk(LibraryBook::DISK);

        abort_unless($disk->exists($book->cover_path), 404);

        return $disk->response($book->cover_path);
    }

    /**
     * Mengalirkan berkas buku dengan penempatan yang diminta.
     *
     * Berkas sengaja disimpan di luar folder publik, jadi hanya
     * buku yang sudah diterbitkan yang bisa dijangkau.
     */
    private function kirim(LibraryBook $book, string $disposisi): StreamedResponse
    {
        abort_unless($book->is_published, 404);

        $disk = Storage::disk(LibraryBook::DISK);

        abort_unless($disk->exists($book->file_path), 404);

        // Dihitung sekali saat dibuka, bukan tiap potongan berkas
        $book->increment('opens');

        return $disk->response(
            $book->file_path,
            $book->file_name,
            [
                'Content-Type' => $book->file_mime,
                'Content-Disposition' => $disposisi
                    . '; filename="' . addslashes($book->file_name) . '"',
            ]
        );
    }
}
