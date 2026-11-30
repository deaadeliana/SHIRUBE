<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PracticeAttempt extends Model
{
    /**
     * Nilai minimal agar sebuah bab dianggap tuntas.
     */
    public const NILAI_TUNTAS = 70;

    protected $fillable = [
        'user_id',
        'chapter_id',
        'total',
        'benar',
        'nilai',
    ];

    protected $casts = [
        'total' => 'integer',
        'benar' => 'integer',
        'nilai' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function tuntas(): bool
    {
        return $this->nilai >= self::NILAI_TUNTAS;
    }
}
