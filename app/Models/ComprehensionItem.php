<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Satu bahan pemahaman: teks bacaan (dokkai) atau rekaman
 * percakapan (choukai), beserta soal-soal yang menanyakannya.
 */
class ComprehensionItem extends Model
{
    public const TIPE = [
        'dokkai' => 'Dokkai — Bacaan',
        'choukai' => 'Choukai — Menyimak',
    ];

    public const LEVELS = [
        'n5' => 'JLPT N5',
        'n4' => 'JLPT N4',
        'n3' => 'JLPT N3',
        'n2' => 'JLPT N2',
        'n1' => 'JLPT N1',
    ];

    /**
     * Rekaman disimpan di luar folder publik, sama seperti
     * berkas perpustakaan.
     */
    public const DISK = 'local';

    public const EKSTENSI_AUDIO = ['mp3', 'm4a', 'wav', 'ogg'];

    protected $fillable = [
        'type',
        'level',
        'title',
        'body',
        'audio_path',
        'audio_name',
        'audio_size',
        'audio_mime',
        'transcript',
        'is_published',
        'sort_order',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'audio_size' => 'integer',
    ];

    public function questions(): HasMany
    {
        return $this->hasMany(ComprehensionQuestion::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeTipe(Builder $query, string $tipe): Builder
    {
        return $query->where('type', $tipe);
    }

    public function adalahChoukai(): bool
    {
        return $this->type === 'choukai';
    }

    public function tipeLabel(): string
    {
        return self::TIPE[$this->type] ?? $this->type;
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->level] ?? strtoupper($this->level);
    }

    /**
     * Siap dipakai di kuis bila sudah tayang dan punya soal,
     * serta bahannya lengkap.
     */
    public function siap(): bool
    {
        if (! $this->is_published || $this->questions()->count() === 0) {
            return false;
        }

        return $this->adalahChoukai()
            ? filled($this->audio_path)
            : filled($this->body);
    }

    public function hapusBerkas(): void
    {
        if ($this->audio_path) {
            Storage::disk(self::DISK)->delete($this->audio_path);
        }
    }
}
