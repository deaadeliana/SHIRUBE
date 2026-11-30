<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LibraryBook extends Model
{
    /**
     * Pengelompokan buku di perpustakaan.
     */
    public const KATEGORI = [
        'tata-bahasa' => 'Tata Bahasa',
        'kanji' => 'Kanji',
        'kosakata' => 'Kosakata',
        'bacaan' => 'Bacaan',

        // Kumpulan soal berbentuk berkas, untuk dibaca apa adanya.
        // Berbeda dari bank soal interaktif yang dikerjakan di Kuis.
        'bank-soal' => 'Bank Soal',

        'latihan' => 'Soal dan Latihan',
        'lainnya' => 'Lainnya',
    ];

    /**
     * Perpustakaan hanya menampung buku dalam bentuk berkas.
     * Rekaman choukai tidak di sini, melainkan menempel pada
     * materi tingkat JLPT yang bersangkutan.
     */
    public const EKSTENSI = ['pdf', 'epub'];

    /**
     * Tingkat JLPT yang dapat dipilih.
     */
    public const LEVELS = [
        'n5' => 'JLPT N5',
        'n4' => 'JLPT N4',
        'n3' => 'JLPT N3',
        'n2' => 'JLPT N2',
        'n1' => 'JLPT N1',
    ];

    /**
     * Cakram tempat berkas buku disimpan.
     */
    public const DISK = 'local';

    protected $fillable = [
        'title',
        'author',
        'description',
        'category',
        'level',
        'file_path',
        'file_name',
        'file_size',
        'file_mime',
        'cover_path',
        'is_published',
        'sort_order',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'file_size' => 'integer',
        'opens' => 'integer',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function kategoriLabel(): string
    {
        return self::KATEGORI[$this->category] ?? $this->category;
    }

    public function levelLabel(): ?string
    {
        return $this->level ? (self::LEVELS[$this->level] ?? null) : null;
    }

    /**
     * Ukuran berkas dalam satuan yang enak dibaca.
     */
    public function ukuran(): string
    {
        $bytes = $this->file_size;

        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024) . ' KB';
        }

        return $bytes . ' B';
    }

    public function adalahPdf(): bool
    {
        return $this->file_mime === 'application/pdf';
    }

    /**
     * Kata untuk tombol dan keterangan, menyesuaikan jenis berkas.
     */
    public function jenis(): string
    {
        if ($this->adalahPdf()) {
            return 'PDF';
        }

        return Str::upper(
            pathinfo($this->file_name, PATHINFO_EXTENSION) ?: 'Berkas'
        );
    }

    /**
     * Membuang berkas buku dan sampulnya dari penyimpanan.
     */
    public function hapusBerkas(): void
    {
        $disk = Storage::disk(self::DISK);

        if ($this->file_path && $disk->exists($this->file_path)) {
            $disk->delete($this->file_path);
        }

        if ($this->cover_path && $disk->exists($this->cover_path)) {
            $disk->delete($this->cover_path);
        }
    }
}
