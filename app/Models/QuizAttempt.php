<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class QuizAttempt extends Model
{
    /**
     * Jenis kuis mengikuti lima bagian ujian JLPT.
     *
     * Kunci "kanji" tidak lagi dipakai untuk kuis baru, tetapi
     * tetap ada supaya riwayat lama masih terbaca namanya.
     */
    public const JENIS = [
        'moji' => 'Huruf · Moji',
        'kosakata' => 'Kosakata · Goi',
        'pola' => 'Pola Kalimat · Bunpou',
        'dokkai' => 'Bacaan · Dokkai',
        'choukai' => 'Menyimak · Choukai',

        // Riwayat lama
        'kanji' => 'Kanji',
    ];

    /**
     * Jenis yang boleh dipilih saat memulai kuis baru.
     */
    public const JENIS_AKTIF = [
        'moji',
        'kosakata',
        'pola',
        'dokkai',
        'choukai',
    ];

    /**
     * Arah soal untuk tiap jenis kuis.
     */
    public const ARAH = [
        'jp_id' => 'Jepang → Indonesia',
        'id_jp' => 'Indonesia → Jepang',
        'kana_romaji' => 'Kana → Cara Baca',
        'romaji_kana' => 'Cara Baca → Kana',
        'kanji_arti' => 'Kanji → Arti',
        'arti_kanji' => 'Arti → Kanji',
        'kanji_baca' => 'Kanji → Cara Baca',
        'pola' => 'Soal pola kalimat',
        'dokkai' => 'Soal bacaan',
        'choukai' => 'Soal menyimak',
    ];

    protected $fillable = [
        'user_id',
        'jenis',
        'arah',
        'sumber',
        'total',
        'benar',
        'nilai',
        'rentetan',
    ];

    protected $casts = [
        'total' => 'integer',
        'benar' => 'integer',
        'nilai' => 'integer',
        'rentetan' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jenisLabel(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    /**
     * Nama bagiannya saja, tanpa keterangan di belakang tanda titik.
     * Dipakai di daftar aktivitas supaya baris tidak kepanjangan.
     */
    public function jenisSingkat(): string
    {
        return Str::before($this->jenisLabel(), ' · ');
    }

    public function arahLabel(): string
    {
        return self::ARAH[$this->arah] ?? $this->arah;
    }
}
