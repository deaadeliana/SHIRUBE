<?php

namespace Tests\Feature;

use Database\Seeders\KanaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman materi hiragana dan katakana.
 */
class KanaMateriTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KanaSeeder::class);
    }

    public function test_tabel_hiragana_terbuka_untuk_pengunjung(): void
    {
        $this->get('/kana')
            ->assertOk()
            ->assertSee('Hiragana dan Katakana')
            ->assertSee('Dasar (gojūon)')
            ->assertSee('Dakuten dan handakuten')
            ->assertSee('Gabungan (yōon)')
            // Huruf dasar beserta cara bacanya
            ->assertSee('あ')
            ->assertSee('が')
            ->assertSee('きゃ');
    }

    public function test_tabel_dapat_ditukar_ke_katakana(): void
    {
        $this->get('/kana?script=katakana')
            ->assertOk()
            ->assertSee('ア')
            ->assertSee('キャ')
            // Hiragana tidak ikut tampil
            ->assertDontSee('あ');
    }

    public function test_aksara_asing_tidak_dikenali(): void
    {
        $this->get('/kana?script=romaji')->assertNotFound();
    }

    public function test_kartu_belajar_dapat_disaring_per_kelompok(): void
    {
        $halaman = $this->get('/kana/belajar?script=hiragana&kelompok=youon');

        // Nomor kartunya diisi lewat skrip, jadi yang tetap di
        // markup hanya jumlah totalnya.
        $halaman->assertOk()
            ->assertSee('dari 33')
            ->assertSee('Gabungan (yōon)');
    }

    public function test_kartu_belajar_memuat_semua_huruf_bila_tanpa_saringan(): void
    {
        $this->get('/kana/belajar')
            ->assertOk()
            ->assertSee('dari 104');
    }

    public function test_kelompok_asing_diabaikan_bukan_mengosongkan_kartu(): void
    {
        // Nilai yang tidak dikenali diperlakukan seperti tanpa saringan
        $this->get('/kana/belajar?kelompok=entah')
            ->assertOk()
            ->assertSee('dari 104');
    }

    public function test_materi_menautkan_halaman_kana(): void
    {
        $this->get('/materi')
            ->assertOk()
            ->assertSee('Hiragana &amp; Katakana', false)
            ->assertSee(route('kana'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Mulai dari Nol')
            ->assertSee(route('kana'));
    }
}
