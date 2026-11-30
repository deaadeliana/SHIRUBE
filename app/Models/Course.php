<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'category',
        'sort_order',
        'is_available',
    ];

    protected $casts = [
        'is_available' => 'boolean',
    ];

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    /**
     * Hanya jalur pembelajaran yang sudah dibuka untuk pengunjung.
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    /**
     * Jalur yang berbasis buku memiliki daftar buku dan bab.
     */
    public function isBookBased(): bool
    {
        return $this->category === 'book';
    }

    /**
     * Jalur tingkat JLPT, yang isinya dibagi lima bagian ujian.
     */
    public function adalahJlpt(): bool
    {
        return str_starts_with($this->slug, 'jlpt-');
    }

    /**
     * Tingkatnya saja, misalnya "n5".
     */
    public function tingkat(): ?string
    {
        return $this->adalahJlpt()
            ? substr($this->slug, 5)
            : null;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
