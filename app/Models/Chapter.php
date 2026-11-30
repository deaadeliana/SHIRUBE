<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Chapter extends Model
{
    protected $fillable = [
        'book_id',
        'chapter_number',
        'title',
        'slug',
        'description',
        'sort_order',
        'is_available',
    ];

    protected $casts = [
        'is_available' => 'boolean',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    /**
     * Mengambil satu materi pada bab ini berdasarkan jenisnya,
     * misalnya kosakata, tata bahasa, atau latihan.
     */
    public function lessonOfType(string $type): ?Lesson
    {
        return $this->lessons
            ->firstWhere('type', $type);
    }

    /**
     * Bab tersedia sebelumnya di dalam buku yang sama,
     * dipakai untuk tombol navigasi antarbab.
     */
    public function previousChapter(): ?self
    {
        return static::where('book_id', $this->book_id)
            ->available()
            ->where('chapter_number', '<', $this->chapter_number)
            ->orderByDesc('chapter_number')
            ->first();
    }

    /**
     * Bab tersedia berikutnya di dalam buku yang sama.
     */
    public function nextChapter(): ?self
    {
        return static::where('book_id', $this->book_id)
            ->available()
            ->where('chapter_number', '>', $this->chapter_number)
            ->orderBy('chapter_number')
            ->first();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
