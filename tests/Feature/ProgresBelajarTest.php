<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\PracticeAttempt;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\ChapterContentSeeder;
use Database\Seeders\ChapterSeeder;
use Database\Seeders\CourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgresBelajarTest extends TestCase
{
    use RefreshDatabase;

    private const URL_BAB_1 = '/materi/minna-no-nihongo/buku-1/bab-1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            CourseSeeder::class,
            BookSeeder::class,
            ChapterSeeder::class,
            ChapterContentSeeder::class,
        ]);
    }

    /**
     * Mengirim jawaban latihan Bab 1, semuanya benar
     * apabila $benarSemua bernilai true.
     */
    private function kerjakanBab1(bool $benarSemua = true)
    {
        $soal = Chapter::where('chapter_number', 1)
            ->firstOrFail()
            ->lessons()
            ->where('type', 'practice')
            ->firstOrFail()
            ->exercises()
            ->orderBy('sort_order')
            ->get();

        $jawaban = [];

        foreach ($soal as $s) {
            if (! $benarSemua) {
                continue;
            }

            $jawaban[$s->id] = $s->isMultipleChoice()
                ? (string) $s->answer_index
                : $s->answer_text;
        }

        return $this->post(
            self::URL_BAB_1 . '/latihan',
            ['jawaban' => $jawaban]
        );
    }

    public function test_nilai_tersimpan_saat_pengguna_sudah_masuk(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $this->kerjakanBab1()->assertRedirect();

        $this->assertDatabaseCount('practice_attempts', 1);

        $percobaan = PracticeAttempt::firstOrFail();

        $this->assertSame($user->id, $percobaan->user_id);
        $this->assertSame(100, $percobaan->nilai);
        $this->assertTrue($percobaan->tuntas());
    }

    public function test_pengunjung_tetap_bisa_latihan_tanpa_tersimpan(): void
    {
        $this->kerjakanBab1()->assertRedirect();

        $this->assertDatabaseCount('practice_attempts', 0);

        // Hasilnya tetap muncul, hanya tidak dicatat
        $this->assertSame(100, session('hasilLatihan')['nilai']);
    }

    public function test_setiap_pengerjaan_dicatat_sebagai_riwayat(): void
    {
        $this->actingAs(User::factory()->create());

        $this->kerjakanBab1(false);
        $this->kerjakanBab1(true);

        $this->assertDatabaseCount('practice_attempts', 2);

        $nilai = PracticeAttempt::orderBy('id')->pluck('nilai')->all();

        $this->assertSame([0, 100], $nilai);
    }

    public function test_halaman_progres_menampilkan_nilai_terbaik(): void
    {
        $this->actingAs(User::factory()->create());

        // Pengerjaan kedua lebih buruk, nilai terbaik tetap 100
        $this->kerjakanBab1(true);
        $this->kerjakanBab1(false);

        $this->get('/progres')
            ->assertOk()
            ->assertSee('Perkenalan Diri')
            ->assertSee('100')
            ->assertSee('Tuntas');
    }

    public function test_progres_menunjukkan_seberapa_jauh_perjalanannya(): void
    {
        $this->actingAs(User::factory()->create());

        $this->kerjakanBab1(true);

        // Satu bab tuntas dari 50 bab yang tersedia
        $this->get('/progres')
            ->assertOk()
            ->assertSee('1 dari 50 bab')
            ->assertSee('2% selesai');
    }

    public function test_progres_menyarankan_bab_berikutnya(): void
    {
        $this->actingAs(User::factory()->create());

        $this->kerjakanBab1(true);

        // Bab 1 sudah tuntas, jadi saran berikutnya Bab 2
        $this->get('/progres')
            ->assertOk()
            ->assertSee('Lanjutkan Belajar')
            ->assertSee('Bab 2 — Kata Tunjuk Benda')
            ->assertSee('belum pernah kamu buka');
    }

    public function test_bab_yang_belum_tuntas_disarankan_diulang(): void
    {
        $this->actingAs(User::factory()->create());

        // Nilai nol, jadi Bab 1 belum tuntas
        $this->kerjakanBab1(false);

        $this->get('/progres')
            ->assertOk()
            ->assertSee('Bab 1 — Perkenalan Diri')
            ->assertSee('Coba Lagi');
    }

    public function test_aktivitas_latihan_muncul_di_garis_waktu(): void
    {
        $this->actingAs(User::factory()->create());

        $this->kerjakanBab1(true);

        $this->get('/progres')
            ->assertOk()
            ->assertSee('Aktivitas Terakhir')
            ->assertSee('Latihan bab')
            ->assertSee('5 dari 5 soal benar');
    }

    public function test_progres_satu_pengguna_tidak_terlihat_oleh_yang_lain(): void
    {
        $dea = User::factory()->create();
        $lain = User::factory()->create();

        $this->actingAs($dea);
        $this->kerjakanBab1();

        // Bab 1 tetap muncul sebagai saran "lanjutkan belajar"
        // untuk siapa pun, yang tidak boleh bocor adalah
        // nilai dan riwayat milik pengguna lain.
        $this->actingAs($lain)
            ->get('/progres')
            ->assertOk()
            ->assertSee('Belum ada yang kamu kerjakan.')
            ->assertDontSee('Nilai Tiap Bab')
            ->assertDontSee('5 dari 5 soal benar');
    }

    public function test_daftar_bab_menandai_nilai_terbaik_pengguna(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $this->kerjakanBab1();

        $this->get('/materi/minna-no-nihongo/buku-1')
            ->assertOk()
            ->assertSee('Nilai terbaikmu 100');
    }

    public function test_daftar_bab_tidak_menampilkan_nilai_untuk_pengunjung(): void
    {
        $this->get('/materi/minna-no-nihongo/buku-1')
            ->assertOk()
            ->assertDontSee('Nilai terbaikmu');
    }

    public function test_progres_kosong_untuk_pengguna_baru(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/progres')
            ->assertOk()
            ->assertSee('Belum ada yang kamu kerjakan.');
    }
}
