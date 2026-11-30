<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Notifications\PemulihanSandi;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            // Sengaja tidak masuk $fillable agar status admin
            // tidak dapat diubah lewat mass assignment.
            'is_admin' => 'boolean',

            'aktif_terakhir' => 'date',
            'streak_hari' => 'integer',
            'streak_terpanjang' => 'integer',
        ];
    }

    /**
     * Surat pemulihan kata sandi, ditulis dalam bahasa Indonesia
     * supaya senada dengan sisa situs.
     */
    public function sendPasswordResetNotification($token): void
    {
        $tautan = url(route('sandi.reset', [
            'token' => $token,
            'email' => $this->email,
        ], false));

        $menit = config('auth.passwords.users.expire', 60);

        $this->notify(new PemulihanSandi($tautan, $menit));
    }

    /**
     * Streak masih hidup kalau pengguna membukanya hari ini
     * atau kemarin. Lewat dari itu, hitungannya sudah putus.
     */
    public function streakHidup(): bool
    {
        if ($this->aktif_terakhir === null) {
            return false;
        }

        return $this->aktif_terakhir->toDateString() >= now()
            ->subDay()
            ->toDateString();
    }

    /**
     * Seluruh riwayat pengerjaan latihan milik pengguna ini.
     */
    public function practiceAttempts(): HasMany
    {
        return $this->hasMany(PracticeAttempt::class);
    }

    /**
     * Riwayat kuis kosakata, kanji, dan pola kalimat.
     */
    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    /**
     * Laporan kesalahan yang pernah dikirim.
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * Testimoni pengguna, paling banyak satu.
     */
    public function testimonial(): HasOne
    {
        return $this->hasOne(Testimonial::class);
    }

    /**
     * Nilai terbaik untuk tiap bab, dipetakan berdasarkan
     * chapter_id agar mudah dipakai di halaman daftar bab.
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    public function nilaiTerbaikPerBab(): \Illuminate\Support\Collection
    {
        return $this->practiceAttempts()
            ->selectRaw('chapter_id, MAX(nilai) as nilai')
            ->groupBy('chapter_id')
            ->pluck('nilai', 'chapter_id');
    }
}
