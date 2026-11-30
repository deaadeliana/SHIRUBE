<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    /**
     * Bagian situs yang bisa dilaporkan.
     */
    public const KATEGORI = [
        'materi' => 'Materi bab',
        'kuis' => 'Soal kuis atau latihan',
        'kanji' => 'Data kanji',
        'lainnya' => 'Lainnya',
    ];

    /**
     * Tahapan penanganan laporan.
     */
    public const STATUS = [
        'baru' => 'Belum dibaca',
        'diproses' => 'Sedang ditangani',
        'selesai' => 'Selesai',
    ];

    protected $fillable = [
        'user_id',
        'kategori',
        'halaman',
        'isi',
        'status',
        'catatan',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kategoriLabel(): string
    {
        return self::KATEGORI[$this->kategori] ?? $this->kategori;
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
