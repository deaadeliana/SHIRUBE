<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Kanji extends Model
{
    /**
     * Tingkat JLPT yang sudah tersedia datanya.
     */
    public const LEVELS = [
        'n5' => 'JLPT N5',
        'n4' => 'JLPT N4',
    ];

    protected $fillable = [
        'character',
        'onyomi',
        'kunyomi',
        'meaning',
        'level',
        'category',
        'example',
        'example_reading',
        'example_meaning',
        'sort_order',
    ];

    public function scopeLevel(Builder $query, string $level): Builder
    {
        return $query->where('level', $level);
    }

    /**
     * Cara baca gabungan untuk ditampilkan di kartu kanji.
     */
    public function caraBaca(): string
    {
        return collect([$this->kunyomi, $this->onyomi])
            ->filter()
            ->implode(' · ');
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->level]
            ?? Str::upper($this->level);
    }
}
