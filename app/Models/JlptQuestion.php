<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu butir soal pada bank soal JLPT.
 */
class JlptQuestion extends Model
{
    /**
     * Bagian ujian yang soalnya berdiri sendiri.
     *
     * Dokkai dan choukai tidak masuk karena perlu bahan
     * bacaan atau rekaman yang menyertainya.
     */
    public const BAGIAN = [
        'moji' => 'Moji — Huruf dan Kanji',
        'goi' => 'Goi — Kosakata',
        'bunpou' => 'Bunpou — Tata Bahasa',
    ];

    /**
     * Jenis kuis yang memakai tiap bagian.
     */
    public const JENIS_KUIS = [
        'moji' => 'moji',
        'goi' => 'kosakata',
        'bunpou' => 'pola',
    ];

    public const LEVELS = [
        'n5' => 'JLPT N5',
        'n4' => 'JLPT N4',
        'n3' => 'JLPT N3',
        'n2' => 'JLPT N2',
        'n1' => 'JLPT N1',
    ];

    protected $fillable = [
        'level',
        'bagian',
        'instruksi',
        'question',
        'options',
        'answer_index',
        'explanation',
        'is_published',
        'sort_order',
    ];

    protected $casts = [
        'options' => 'array',
        'answer_index' => 'integer',
        'is_published' => 'boolean',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeBagian(Builder $query, string $bagian): Builder
    {
        return $query->where('bagian', $bagian);
    }

    /**
     * Bagian yang sesuai dengan satu jenis kuis, misalnya
     * jenis "kosakata" mengambil soal bagian "goi".
     */
    public static function bagianUntukJenis(string $jenis): ?string
    {
        $peta = array_flip(self::JENIS_KUIS);

        return $peta[$jenis] ?? null;
    }

    public function bagianLabel(): string
    {
        return self::BAGIAN[$this->bagian] ?? $this->bagian;
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->level] ?? strtoupper($this->level);
    }

    public function jawaban(): ?string
    {
        return $this->options[$this->answer_index] ?? null;
    }
}
