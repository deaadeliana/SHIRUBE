<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComprehensionQuestion extends Model
{
    protected $fillable = [
        'comprehension_item_id',
        'question',
        'options',
        'answer_index',
        'explanation',
        'sort_order',
    ];

    protected $casts = [
        'options' => 'array',
        'answer_index' => 'integer',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ComprehensionItem::class, 'comprehension_item_id');
    }

    public function jawaban(): ?string
    {
        return $this->options[$this->answer_index] ?? null;
    }
}
