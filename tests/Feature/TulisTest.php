<?php

namespace Tests\Feature;

use Database\Seeders\KanaSeeder;
use Database\Seeders\KanjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Latihan menulis: urutan coretan kana dan kanji.
 */
class TulisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([KanaSeeder::class, KanjiSeeder::class]);
    }

    public function test_halaman_terbuka_dan_memuat_pemilih_huruf(): void
    {
        $this->get('/tulis')
            ->assertOk()
            ->assertSee('Latihan Menulis')
            ->assertSee('Hiragana')
            ->assertSee('Katakana')
            ->assertSee('Kanji N5')
            // Kredit lisensi wajib tampil
            ->assertSee('KanjiVG')
            ->assertSee('CC BY-SA 3.0');
    }

    public function test_huruf_dapat_dipilih_lewat_alamat(): void
    {
        $this->get('/tulis?huruf=' . urlencode('車'))
            ->assertOk()
            ->assertSee('車');
    }

    public function test_huruf_asing_jatuh_ke_pilihan_bawaan(): void
    {
        // Tidak error, cukup kembali ke huruf pertama
        $this->get('/tulis?huruf=' . urlencode('Z'))
            ->assertOk()
            ->assertSee('あ');
    }

    public function test_data_coretan_tersedia_untuk_kana_dan_kanji(): void
    {
        foreach (['あ' => '03042', 'ア' => '030a2', '車' => '08eca'] as $hex) {
            $berkas = public_path('coretan/' . $hex . '.json');

            $this->assertFileExists(
                $berkas,
                'Data coretan belum diimpor: ' . $hex
            );

            $isi = json_decode(file_get_contents($berkas), true);

            $this->assertSame(109, $isi['kanvas']);
            $this->assertNotEmpty($isi['coretan']);

            // Tiap coretan berupa jalur SVG
            foreach ($isi['coretan'] as $jalur) {
                $this->assertStringStartsWith('M', $jalur);
            }
        }
    }

    public function test_jumlah_coretan_sesuai_hurufnya(): void
    {
        $data = json_decode(
            file_get_contents(public_path('coretan/08eca.json')),
            true
        );

        // 車 ditulis dengan tujuh coretan
        $this->assertCount(7, $data['coretan']);
        $this->assertCount(7, $data['nomor']);
    }
}
