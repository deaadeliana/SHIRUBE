<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    /**
     * Lima bagian ujian JLPT. Tiap bagian menempati satu "buku"
     * di dalam jalur tingkatnya, lengkap dengan bab dan latihan.
     */
    public const BAGIAN = [
        'moji' => [
            'volume' => 1,
            'lambang' => '文字',
            'title' => 'Moji — Huruf dan Kanji',
            'description' => 'Mengenali dan membaca hiragana, '
                . 'katakana, serta kanji.',
        ],
        'goi' => [
            'volume' => 2,
            'lambang' => '語彙',
            'title' => 'Goi — Kosakata',
            'description' => 'Menguasai kosakata yang sering '
                . 'muncul di tingkat ini.',
        ],
        'bunpou' => [
            'volume' => 3,
            'lambang' => '文法',
            'title' => 'Bunpou — Tata Bahasa',
            'description' => 'Memahami pola kalimat dan '
                . 'tata bahasa.',
        ],
        'dokkai' => [
            'volume' => 4,
            'lambang' => '読解',
            'title' => 'Dokkai — Bacaan',
            'description' => 'Memahami teks dan bacaan '
                . 'berbahasa Jepang.',
        ],
        'choukai' => [
            'volume' => 5,
            'lambang' => '聴解',
            'title' => 'Choukai — Menyimak',
            'description' => 'Memahami percakapan lewat '
                . 'rekaman audio.',
        ],
    ];

    protected $fillable = [
        'course_id',
        'volume',
        'title',
        'slug',
        'description',
        'sort_order',
        'is_available',
    ];

    protected $casts = [
        'is_available' => 'boolean',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    /**
     * Buku ini salah satu dari lima bagian ujian JLPT?
     */
    public function adalahBagian(): bool
    {
        return array_key_exists($this->slug, self::BAGIAN);
    }

    /**
     * Rekaman audio hanya menempel pada bab bagian choukai.
     */
    public function perluAudio(): bool
    {
        return $this->slug === 'choukai';
    }

    /**
     * Lambang kanji untuk kartu di halaman jalur.
     */
    public function lambang(): string
    {
        if ($this->adalahBagian()) {
            return self::BAGIAN[$this->slug]['lambang'];
        }

        return $this->volume === 1 ? '第一' : '第二';
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
