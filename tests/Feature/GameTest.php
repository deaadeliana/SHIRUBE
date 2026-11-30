<?php

namespace Tests\Feature;

use App\Data\GambarKata;
use App\Models\Kanji;
use Database\Seeders\KanaSeeder;
use Database\Seeders\KanjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Permainan mencocokkan kartu.
 */
class GameTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_game_terbuka_untuk_pengunjung(): void
    {
        $this->seed(KanaSeeder::class);

        $this->get('/game')
            ->assertOk()
            ->assertSee('Cocokkan Kartu')
            // Papan skor menyebut jumlah pasangannya
            ->assertSee('Pasangan')
            ->assertSee('/ 8');
    }

    public function test_mode_dapat_diganti(): void
    {
        $this->seed([KanaSeeder::class, KanjiSeeder::class]);

        $halaman = $this->get('/game?mode=kanji-n5');

        $halaman->assertOk()
            ->assertSee('Cocokkan kanji dengan artinya');
    }

    public function test_mode_asing_jatuh_ke_hiragana(): void
    {
        $this->seed(KanaSeeder::class);

        $this->get('/game?mode=entah')
            ->assertOk()
            ->assertSee('Cocokkan huruf dengan cara bacanya');
    }

    public function test_bahan_kurang_diberi_tahu_bukan_papan_rusak(): void
    {
        // Tanpa data sama sekali, papannya tidak dipaksa tampil
        $this->get('/game?mode=kanji-n4')
            ->assertOk()
            ->assertSee('Bahan untuk mode ini belum cukup');
    }

    public function test_arti_kembar_tidak_dipakai_sebagai_pasangan(): void
    {
        // Dua kanji berbeda dengan arti sama membuat kartu artinya
        // terlihat benar untuk dua pasangan sekaligus.
        foreach (['一', '二', '三', '四', '五'] as $i => $char) {
            Kanji::create([
                'character' => $char,
                'meaning' => 'Angka',
                'level' => 'n5',
                'category' => 'Angka',
                'sort_order' => $i,
            ]);
        }

        $halaman = $this->get('/game?mode=kanji-n5');

        // Hanya satu pasangan yang lolos, jadi papannya belum cukup
        $halaman->assertOk()
            ->assertSee('Bahan untuk mode ini belum cukup');
    }

    public function test_tautan_game_ada_di_navigasi(): void
    {
        $this->seed(KanaSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee(route('game'));
    }

    /*
    |--------------------------------------------------------------
    | Hujan Huruf
    |--------------------------------------------------------------
    */

    public function test_permainan_hujan_terbuka(): void
    {
        $this->seed(KanaSeeder::class);

        $this->get('/game?jenis=hujan')
            ->assertOk()
            ->assertSee('Hujan Huruf')
            ->assertSee('Mulai Main')
            ->assertSee('Rekormu');
    }

    public function test_kedua_permainan_dapat_ditukar(): void
    {
        $this->seed(KanaSeeder::class);

        $this->get('/game?jenis=hujan')
            ->assertOk()
            ->assertSee(route('game', ['jenis' => 'cocok']));

        $this->get('/game?jenis=cocok')
            ->assertOk()
            ->assertSee('Cocokkan Kartu')
            ->assertSee(route('game', ['jenis' => 'hujan']))
            ->assertSee(route('game', ['jenis' => 'gambar']));
    }

    public function test_jenis_asing_jatuh_ke_cocokkan_kartu(): void
    {
        $this->seed(KanaSeeder::class);

        $this->get('/game?jenis=entah')
            ->assertOk()
            ->assertSee('Cocokkan Kartu')
            ->assertDontSee('Hujan Huruf</h1>', false);
    }

    /*
    |--------------------------------------------------------------
    | Tebak Gambar
    |--------------------------------------------------------------
    */

    public function test_permainan_tebak_gambar_terbuka(): void
    {
        // Bahannya tidak bergantung basis data
        $this->get('/game?jenis=gambar')
            ->assertOk()
            ->assertSee('Tebak Gambar')
            ->assertSee('Mulai Main')
            ->assertSee('Hewan')
            ->assertSee('Anggota Badan');
    }

    public function test_tebak_gambar_dapat_disaring_per_kelompok(): void
    {
        $halaman = $this->get('/game?jenis=gambar&kelompok=hewan');

        $halaman->assertOk()
            ->assertSee('ねこ')
            // Kelompok lain tidak ikut terbawa
            ->assertDontSee('ぎんこう');
    }

    public function test_tiap_kata_bergambar_lengkap_isinya(): void
    {
        foreach (GambarKata::ambil() as $kata) {
            $this->assertNotEmpty($kata['gambar']);
            $this->assertNotEmpty($kata['jepang']);
            $this->assertNotEmpty($kata['baca']);
            $this->assertNotEmpty($kata['arti']);
        }
    }

    public function test_tidak_ada_kata_bergambar_yang_kembar(): void
    {
        $semua = GambarKata::ambil();

        // Kata kembar membuat dua pilihan sama-sama benar
        $jepang = array_column($semua, 'jepang');
        $this->assertSame($jepang, array_unique($jepang));

        // Gambar kembar membuat soalnya rancu
        $gambar = array_column($semua, 'gambar');
        $this->assertSame($gambar, array_unique($gambar));
    }

    public function test_setiap_kelompok_cukup_untuk_membuat_pilihan(): void
    {
        // Satu soal perlu empat pilihan: kunci dan tiga pengecoh
        foreach (array_keys(GambarKata::KELOMPOK) as $kelompok) {
            $this->assertGreaterThanOrEqual(
                4,
                count(GambarKata::ambil($kelompok)),
                'Kelompok ' . $kelompok . ' kurang dari empat kata.'
            );
        }
    }

    public function test_hujan_butuh_lebih_banyak_bahan(): void
    {
        // Hanya lima kanji: cukup untuk kartu, kurang untuk hujan
        foreach (['日', '月', '火', '水', '木'] as $i => $char) {
            Kanji::create([
                'character' => $char,
                'meaning' => 'Arti ' . $i,
                'level' => 'n5',
                'category' => 'Alam',
                'sort_order' => $i,
            ]);
        }

        $this->get('/game?jenis=cocok&mode=kanji-n5')
            ->assertOk()
            ->assertDontSee('Bahan untuk mode ini belum cukup');

        $this->get('/game?jenis=hujan&mode=kanji-n5')
            ->assertOk()
            ->assertSee('Bahan untuk mode ini belum cukup');
    }
}
