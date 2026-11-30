<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrammarPoint extends Model
{
    protected $fillable = [
        'lesson_id',
        'pattern',
        'explanation',
        'example_japanese',
        'example_romaji',
        'example_meaning',
        'sort_order',
    ];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
