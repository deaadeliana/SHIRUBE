<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lesson extends Model
{
    /**
     * Jenis materi yang dikenali SHIRUBE.
     */
    public const TYPES = [
        'vocabulary' => 'Kosakata',
        'grammar' => 'Tata Bahasa',
        'practice' => 'Latihan',
    ];

    protected $fillable = [
        'course_id',
        'chapter_id',
        'title',
        'slug',
        'type',
        'content',
        'sort_order',
        'is_published',
    ];

    protected $casts = [
        'is_published' => 'boolean',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function vocabularies(): HasMany
    {
        return $this->hasMany(Vocabulary::class);
    }

    public function grammarPoints(): HasMany
    {
        return $this->hasMany(GrammarPoint::class);
    }

    public function exercises(): HasMany
    {
        return $this->hasMany(Exercise::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * Nama jenis materi dalam bahasa Indonesia.
     */
    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    /**
     * Jumlah isi materi sesuai jenisnya, dipakai pada panel admin.
     */
    public function itemsCount(): int
    {
        return match ($this->type) {
            'vocabulary' => $this->vocabularies()->count(),
            'grammar' => $this->grammarPoints()->count(),
            'practice' => $this->exercises()->count(),
            default => 0,
        };
    }
}
