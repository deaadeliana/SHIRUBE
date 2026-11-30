<?php

namespace Tests\Feature;

use App\Models\ComprehensionItem;
use App\Models\QuizAttempt;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\ChapterContentSeeder;
use Database\Seeders\ChapterSeeder;
use Database\Seeders\CourseSeeder;
use Database\Seeders\KanaSeeder;
use Database\Seeders\KanjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman tingkat JLPT: daftar periksa yang mengumpulkan
 * bahan yang sudah ada, bukan jalur materi tersendiri.
 */
class JlptPersiapanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            CourseSeeder::class,
            BookSeeder::class,
            ChapterSeeder::class,
            ChapterContentSeeder::class,
            KanjiSeeder::class,
            KanaSeeder::class,
        ]);
    }

    public function test_daftar_periksa_memuat_angka_yang_sebenarnya(): void
    {
        $halaman = $this->get('/materi/jlpt-n5');

        $halaman->assertOk()
            ->assertSee('208 huruf kana')
            ->assertSee('103 kanji')
            ->assertSee('359 kosakata')
            ->assertSee('144 pola kalimat');
    }

    public function test_kana_hanya_ditagih_di_tingkat_dasar(): void
    {
        $this->get('/materi/jlpt-n4')
            ->assertOk()
            ->assertSee('158 kanji')
            ->assertDontSee('huruf kana');
    }

    public function test_bagian_tanpa_bahan_ditandai_belum_siap(): void
    {
        $this->get('/materi/jlpt-n5')
            ->assertOk()
            ->assertSee('Bahan Dokkai belum disiapkan pengelola.')
            ->assertSee('Bahan Choukai belum disiapkan pengelola.')
            // Tiga dari lima bagian sudah ada isinya
            ->assertSee('3 dari 5 bagian');
    }

    public function test_bahan_yang_sudah_tayang_ikut_terhitung(): void
    {
        $item = ComprehensionItem::create([
            'type' => 'dokkai',
            'level' => 'n5',
            'title' => 'Jadwal Akhir Pekan',
            'body' => 'Teks bacaan contoh.',
            'is_published' => true,
            'sort_order' => 1,
        ]);

        $item->questions()->create([
            'question' => 'Kapan acaranya?',
            'options' => ['Pagi', 'Malam'],
            'answer_index' => 0,
            'sort_order' => 1,
        ]);

        $this->get('/materi/jlpt-n5')
            ->assertOk()
            ->assertSee('1 bacaan')
            ->assertSee('4 dari 5 bagian');
    }

    public function test_tombol_latihan_langsung_memulai_kuis(): void
    {
        // Tanpa singgah ke halaman pengaturan kuis
        $this->post('/kuis/mulai', [
            'jenis' => 'kosakata',
            'sumber' => 'level',
            'level' => 'n5',
            'arah' => 'jp_id',
            'jumlah' => 10,
        ])->assertRedirect(route('kuis.main'));

        $sesi = session('kuis.sesi');

        $this->assertCount(10, $sesi['soal']);
        $this->assertSame('Kosakata N5', $sesi['sumber']);
    }

    public function test_progres_bagian_muncul_untuk_pengguna_yang_masuk(): void
    {
        $user = User::factory()->create();

        QuizAttempt::create([
            'user_id' => $user->id,
            'jenis' => 'kosakata',
            'arah' => 'jp_id',
            'sumber' => 'Kosakata N5',
            'total' => 10,
            'benar' => 8,
            'nilai' => 80,
            'rentetan' => 4,
        ]);

        $this->actingAs($user)
            ->get('/materi/jlpt-n5')
            ->assertOk()
            ->assertSee('Nilai kuis tertingginya')
            ->assertSee('80')
            ->assertSee('Belum pernah kamu kuis-kan');
    }

    public function test_pengunjung_diajak_masuk_untuk_melihat_progres(): void
    {
        $this->get('/materi/jlpt-n5')
            ->assertOk()
            ->assertSee('untuk melihat progresmu')
            ->assertDontSee('Nilai kuis tertingginya');
    }

    public function test_tingkat_yang_belum_dibuka_tidak_dapat_diakses(): void
    {
        $this->get('/materi/jlpt-n2')->assertNotFound();
    }
}
