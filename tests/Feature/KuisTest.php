<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Kanji;
use App\Models\QuizAttempt;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\ChapterContentSeeder;
use Database\Seeders\ChapterSeeder;
use Database\Seeders\CourseSeeder;
use Database\Seeders\KanjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KuisTest extends TestCase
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
        ]);
    }

    private function bukuSatu(): Book
    {
        return Book::where('volume', 1)->firstOrFail();
    }

    /**
     * Memulai kuis lalu mengambil soal yang tersimpan di session.
     */
    private function mulaiKuis(array $pengaturan): array
    {
        $this->post('/kuis/mulai', $pengaturan)
            ->assertRedirect(route('kuis.main'));

        $sesi = session('kuis.sesi');

        $this->assertNotNull($sesi, 'Sesi kuis tidak tersimpan.');

        return $sesi;
    }

    public function test_halaman_pengaturan_kuis_dapat_dibuka(): void
    {
        // Kelima bagian ujian JLPT tersedia sebagai pilihan
        $this->get('/kuis')
            ->assertOk()
            ->assertSee('Moji')
            ->assertSee('Goi')
            ->assertSee('Bunpou')
            ->assertSee('Dokkai')
            ->assertSee('Choukai');
    }

    public function test_kuis_kosakata_minna_hanya_memakai_bab_yang_dipilih(): void
    {
        $sesi = $this->mulaiKuis([
            'jenis' => 'kosakata',
            'sumber' => 'minna',
            'book_id' => $this->bukuSatu()->id,
            'bab_dari' => 1,
            'bab_sampai' => 3,
            'arah' => 'jp_id',
            'jumlah' => 10,
        ]);

        $this->assertCount(10, $sesi['soal']);
        $this->assertSame('Minna no Nihongo I · Bab 1–3', $sesi['sumber']);

        // Catatan tiap soal harus menyebut bab 1, 2, atau 3 saja
        foreach ($sesi['soal'] as $soal) {
            $this->assertMatchesRegularExpression(
                '/^Bab [123] /u',
                $soal['catatan']
            );
        }
    }

    public function test_arah_soal_menentukan_isi_pertanyaan(): void
    {
        $pengaturan = [
            'jenis' => 'kosakata',
            'sumber' => 'minna',
            'book_id' => $this->bukuSatu()->id,
            'bab_dari' => 1,
            'bab_sampai' => 1,
            'jumlah' => 5,
        ];

        // Jepang ke Indonesia: pertanyaannya huruf Jepang
        $jpId = $this->mulaiKuis($pengaturan + ['arah' => 'jp_id']);

        $this->assertMatchesRegularExpression(
            '/\p{Hiragana}|\p{Katakana}|\p{Han}/u',
            $jpId['soal'][0]['prompt']
        );

        // Indonesia ke Jepang: jawabannya yang huruf Jepang
        $idJp = $this->mulaiKuis($pengaturan + ['arah' => 'id_jp']);

        $kunci = $idJp['soal'][0]['pilihan'][$idJp['soal'][0]['kunci']];

        $this->assertMatchesRegularExpression(
            '/\p{Hiragana}|\p{Katakana}|\p{Han}/u',
            $kunci
        );
    }

    public function test_kuis_kosakata_dapat_memakai_sumber_level_jlpt(): void
    {
        $sesi = $this->mulaiKuis([
            'jenis' => 'kosakata',
            'sumber' => 'level',
            'level' => 'n5',
            'arah' => 'jp_id',
            'jumlah' => 20,
        ]);

        $this->assertCount(20, $sesi['soal']);
        $this->assertSame('Kosakata N5', $sesi['sumber']);
    }

    public function test_kuis_kanji_selalu_memakai_tingkat_jlpt(): void
    {
        // Meskipun sumber minna dikirim, moji tetap dipaksa ke level
        $sesi = $this->mulaiKuis([
            'jenis' => 'moji',
            'sumber' => 'minna',
            'level' => 'n5',
            'arah' => 'kanji_arti',
            'jumlah' => 10,
        ]);

        $this->assertSame('Kanji N5', $sesi['sumber']);

        $karakter = collect($sesi['soal'])->pluck('prompt');

        $this->assertSame(
            $karakter->count(),
            Kanji::whereIn('character', $karakter)->count()
        );
    }

    public function test_soal_kanji_tidak_membocorkan_contoh_kata(): void
    {
        $sesi = $this->mulaiKuis([
            'jenis' => 'moji',
            'level' => 'n5',
            'sumber' => 'level',
            'arah' => 'kanji_baca',
            'jumlah' => 10,
        ]);

        // Contoh kata memuat cara bacanya, jadi tidak boleh
        // tampil saat soal dikerjakan
        foreach ($sesi['soal'] as $soal) {
            $this->assertNull($soal['catatan']);
        }

        $this->get('/kuis/main')
            ->assertOk()
            ->assertDontSee('Contoh:');
    }

    public function test_kuis_pola_mengambil_soal_dari_bab_terpilih(): void
    {
        $sesi = $this->mulaiKuis([
            'jenis' => 'pola',
            'sumber' => 'level',
            'book_id' => $this->bukuSatu()->id,
            'bab_dari' => 1,
            'bab_sampai' => 5,
            'arah' => 'pola',
            'jumlah' => 10,
        ]);

        // Pola selalu dipaksa bersumber dari bab Minna
        $this->assertSame('Minna no Nihongo I · Bab 1–5', $sesi['sumber']);

        foreach ($sesi['soal'] as $soal) {
            $this->assertMatchesRegularExpression(
                '/^Bab [1-5] /u',
                $soal['catatan']
            );
        }
    }

    public function test_tiap_soal_punya_empat_pilihan_tanpa_kembar(): void
    {
        $sesi = $this->mulaiKuis([
            'jenis' => 'kosakata',
            'sumber' => 'level',
            'level' => 'n5',
            'arah' => 'jp_id',
            'jumlah' => 20,
        ]);

        foreach ($sesi['soal'] as $soal) {
            $this->assertCount(4, $soal['pilihan']);

            $this->assertSame(
                $soal['pilihan'],
                array_values(array_unique($soal['pilihan'])),
                'Ada pilihan jawaban yang kembar.'
            );

            $this->assertArrayHasKey($soal['kunci'], $soal['pilihan']);
        }
    }

    public function test_penilaian_dihitung_ulang_di_server(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $sesi = $this->mulaiKuis([
            'jenis' => 'moji',
            'sumber' => 'level',
            'level' => 'n5',
            'arah' => 'kanji_arti',
            'jumlah' => 10,
        ]);

        // Menjawab benar lima soal pertama saja
        $jawaban = [];

        foreach ($sesi['soal'] as $i => $soal) {
            if ($i >= 5) {
                break;
            }

            $jawaban[$i] = $soal['kunci'];
        }

        $this->post('/kuis/selesai', ['jawaban' => $jawaban])
            ->assertRedirect(route('kuis.hasil'));

        $percobaan = QuizAttempt::firstOrFail();

        $this->assertSame(5, $percobaan->benar);
        $this->assertSame(10, $percobaan->total);
        $this->assertSame(50, $percobaan->nilai);
        $this->assertSame(5, $percobaan->rentetan);
        $this->assertSame($user->id, $percobaan->user_id);
    }

    public function test_hasil_kuis_pengunjung_tidak_disimpan(): void
    {
        $sesi = $this->mulaiKuis([
            'jenis' => 'kosakata',
            'sumber' => 'level',
            'level' => 'n5',
            'arah' => 'jp_id',
            'jumlah' => 10,
        ]);

        $jawaban = collect($sesi['soal'])
            ->map(fn ($s) => $s['kunci'])
            ->all();

        $this->post('/kuis/selesai', ['jawaban' => $jawaban])
            ->assertRedirect(route('kuis.hasil'));

        $this->assertDatabaseCount('quiz_attempts', 0);

        $this->get('/kuis/hasil')
            ->assertOk()
            ->assertSee('100')
            ->assertSee('untuk menyimpan nilai kuis');
    }

    public function test_sesi_kuis_dibersihkan_setelah_selesai(): void
    {
        $this->mulaiKuis([
            'jenis' => 'kosakata',
            'sumber' => 'level',
            'level' => 'n5',
            'arah' => 'jp_id',
            'jumlah' => 10,
        ]);

        $this->post('/kuis/selesai', ['jawaban' => []]);

        // Membuka halaman permainan lagi harus kembali ke pengaturan
        $this->get('/kuis/main')->assertRedirect(route('kuis'));
    }

    public function test_halaman_permainan_tanpa_sesi_dialihkan(): void
    {
        $this->get('/kuis/main')->assertRedirect(route('kuis'));
        $this->get('/kuis/hasil')->assertRedirect(route('kuis'));
    }

    public function test_rentang_bab_terbalik_tetap_diterima(): void
    {
        $sesi = $this->mulaiKuis([
            'jenis' => 'kosakata',
            'sumber' => 'minna',
            'book_id' => $this->bukuSatu()->id,
            'bab_dari' => 5,
            'bab_sampai' => 2,
            'arah' => 'jp_id',
            'jumlah' => 10,
        ]);

        $this->assertSame('Minna no Nihongo I · Bab 2–5', $sesi['sumber']);
    }

    public function test_riwayat_kuis_muncul_di_halaman_progres(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $sesi = $this->mulaiKuis([
            'jenis' => 'moji',
            'sumber' => 'level',
            'level' => 'n5',
            'arah' => 'kanji_arti',
            'jumlah' => 10,
        ]);

        $this->post('/kuis/selesai', [
            'jawaban' => collect($sesi['soal'])
                ->map(fn ($s) => $s['kunci'])
                ->all(),
        ]);

        $this->get('/progres')
            ->assertOk()
            ->assertSee('Aktivitas Terakhir')
            ->assertSee('Kuis Huruf')
            ->assertSee('Kanji N5');
    }
}
