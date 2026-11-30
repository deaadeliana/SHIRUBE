<?php

namespace Tests\Feature;

use App\Models\Kanji;
use App\Models\User;
use Database\Seeders\KanjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KanjiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([KanjiSeeder::class]);

        $this->admin = User::factory()->create();
        $this->admin->is_admin = true;
        $this->admin->save();
    }

    public function test_halaman_kanji_menampilkan_daftar_n5(): void
    {
        $this->get('/kanji')
            ->assertOk()
            ->assertSee('日')
            ->assertSee('Hari; matahari')
            ->assertSee('にほん');
    }

    public function test_tingkat_yang_belum_ada_mengembalikan_404(): void
    {
        $this->get('/kanji?level=n1')->assertNotFound();
    }

    public function test_daftar_kanji_dapat_dipilih_tingkatnya(): void
    {
        $this->get('/kanji?level=n4')
            ->assertOk()
            ->assertSee('Kanji N4')
            // 働 hanya ada di N4
            ->assertSee('働')
            // 日 hanya ada di N5
            ->assertDontSee('Hari; matahari');
    }

    public function test_seeder_mengisi_dua_tingkat_kanji(): void
    {
        $this->assertGreaterThanOrEqual(100, Kanji::where('level', 'n5')->count());
        $this->assertGreaterThanOrEqual(100, Kanji::where('level', 'n4')->count());

        // Setiap kanji wajib punya arti dan minimal satu cara baca
        $tanpaBaca = Kanji::whereNull('onyomi')
            ->whereNull('kunyomi')
            ->count();

        $this->assertSame(0, $tanpaBaca);

        $this->assertSame(0, Kanji::whereNull('category')->count());
        $this->assertSame(0, Kanji::where('meaning', '')->count());
    }

    public function test_kartu_belajar_dapat_disaring_per_tema(): void
    {
        $this->get('/kanji/belajar?level=n5')
            ->assertOk()
            ->assertSee('Kartu Kanji', false);

        $this->get('/kanji/belajar?level=n5&kategori=Angka dan Bilangan')
            ->assertOk()
            ->assertSee('Angka dan Bilangan');

        // Tema yang tidak ada isinya ditolak
        $this->get('/kanji/belajar?level=n5&kategori=Tema Karangan')
            ->assertNotFound();
    }

    public function test_pengunjung_tidak_dapat_mengelola_kanji(): void
    {
        $this->get('/admin/kanji')->assertRedirect('/masuk');

        $this->actingAs(User::factory()->create())
            ->get('/admin/kanji')
            ->assertForbidden();
    }

    public function test_panel_kanji_punya_pencarian_dan_pilihan_tingkat(): void
    {
        $halaman = $this->actingAs($this->admin)->get('/admin/kanji');

        $halaman->assertOk()
            // Kotak pencarian
            ->assertSee('data-cari="#tabel-kanji tbody tr"', false)
            ->assertSee('Cari kanji, arti, atau tema')
            // Kedua tingkat dapat dijangkau tanpa mengetik URL
            ->assertSee(
                'href="' . route('admin.kanji.index', ['level' => 'n4']) . '"',
                false
            )
            ->assertSee('JLPT N5')
            ->assertSee('JLPT N4');
    }

    public function test_panel_kanji_dapat_dibuka_pada_tingkat_n4(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/kanji?level=n4')
            ->assertOk()
            ->assertSee('Daftar Kanji N4')
            ->assertSee('働');
    }

    public function test_daftar_bab_pembelajar_punya_pencarian(): void
    {
        $this->seed([
            \Database\Seeders\CourseSeeder::class,
            \Database\Seeders\BookSeeder::class,
            \Database\Seeders\ChapterSeeder::class,
        ]);

        $this->get('/materi/minna-no-nihongo/buku-1')
            ->assertOk()
            ->assertSee('Cari nomor atau judul bab')
            ->assertSee('data-cari=".learning-card"', false);
    }

    public function test_admin_dapat_menambah_kanji(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.kanji.store'), [
                'character' => '読',
                'kunyomi' => 'よ(む)',
                'onyomi' => 'ドク',
                'meaning' => 'Membaca',
                'level' => 'n5',
                'sort_order' => 999,
            ])
            ->assertSessionHasErrors('character');

        // 猫 belum ada di daftar N5 maupun N4
        $this->actingAs($this->admin)
            ->post(route('admin.kanji.store'), [
                'character' => '猫',
                'kunyomi' => 'ねこ',
                'onyomi' => 'ビョウ',
                'meaning' => 'Kucing',
                'level' => 'n5',
                'sort_order' => 999,
            ])
            ->assertRedirect(route('admin.kanji.index', ['level' => 'n5']));

        $this->assertDatabaseHas('kanjis', [
            'character' => '猫',
            'meaning' => 'Kucing',
        ]);
    }

    public function test_admin_dapat_mengedit_dan_menghapus_kanji(): void
    {
        $kanji = Kanji::where('character', '山')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.kanji.update', $kanji), [
                'character' => '山',
                'kunyomi' => 'やま',
                'onyomi' => 'サン',
                'meaning' => 'Gunung (diperbarui)',
                'level' => 'n5',
                'sort_order' => $kanji->sort_order,
            ])
            ->assertRedirect();

        $this->assertSame(
            'Gunung (diperbarui)',
            $kanji->fresh()->meaning
        );

        $this->actingAs($this->admin)
            ->delete(route('admin.kanji.destroy', $kanji))
            ->assertRedirect();

        $this->assertDatabaseMissing('kanjis', ['id' => $kanji->id]);
    }
}
