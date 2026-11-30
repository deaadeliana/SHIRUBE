<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Exercise extends Model
{
    public const TYPE_MULTIPLE_CHOICE = 'multiple_choice';
    public const TYPE_SHORT_ANSWER = 'short_answer';

    protected $fillable = [
        'lesson_id',
        'type',
        'question',
        'options',
        'answer_index',
        'answer_text',
        'explanation',
        'sort_order',
    ];

    protected $casts = [
        'options' => 'array',
    ];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function isMultipleChoice(): bool
    {
        return $this->type === self::TYPE_MULTIPLE_CHOICE;
    }

    /**
     * Jawaban benar dalam bentuk teks, untuk ditampilkan
     * pada halaman hasil latihan.
     */
    public function correctAnswer(): string
    {
        if ($this->isMultipleChoice()) {
            return $this->options[$this->answer_index] ?? '';
        }

        return (string) $this->answer_text;
    }

    /**
     * Memeriksa jawaban yang dikirim peserta.
     */
    public function isCorrect(mixed $jawaban): bool
    {
        if ($jawaban === null || $jawaban === '') {
            return false;
        }

        if ($this->isMultipleChoice()) {
            return (int) $jawaban === (int) $this->answer_index;
        }

        return $this->normalize((string) $jawaban)
            === $this->normalize((string) $this->answer_text);
    }

    /**
     * Menyamakan bentuk jawaban isian agar perbedaan spasi
     * dan huruf besar/kecil tidak dianggap salah.
     */
    private function normalize(string $value): string
    {
        $value = str_replace(
            ['　', '。', '、'],
            ['', '', ''],
            $value
        );

        return mb_strtolower(trim(preg_replace('/\s+/u', '', $value)));
    }
}
