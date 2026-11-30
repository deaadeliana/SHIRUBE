<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Kana extends Model
{
    public $timestamps = false;

    public const SCRIPTS = [
        'hiragana' => 'Hiragana',
        'katakana' => 'Katakana',
    ];

    public const KELOMPOK = [
        'gojuon' => 'Dasar (gojūon)',
        'dakuten' => 'Dakuten dan handakuten',
        'youon' => 'Gabungan (yōon)',
    ];

    protected $fillable = [
        'character',
        'romaji',
        'script',
        'kelompok',
        'baris',
        'sort_order',
    ];

    public function scopeScript(Builder $query, string $script): Builder
    {
        return $query->where('script', $script);
    }

    public function scopeKelompok(Builder $query, string $kelompok): Builder
    {
        return $query->where('kelompok', $kelompok);
    }

    public function scriptLabel(): string
    {
        return self::SCRIPTS[$this->script] ?? $this->script;
    }
}
