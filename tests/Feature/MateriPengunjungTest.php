<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Chapter;
use App\Models\Course;
use Database\Seeders\BookSeeder;
use Database\Seeders\ChapterContentSeeder;
use Database\Seeders\ChapterSeeder;
use Database\Seeders\CourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MateriPengunjungTest extends TestCase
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
        ]);
    }

    public function test_halaman_daftar_materi_menampilkan_jalur_pembelajaran(): void
    {
        $this->get('/materi')
            ->assertOk()
            ->assertSee('Minna no Nihongo')
            ->assertSee('JLPT N5');
    }

    public function test_halaman_buku_menampilkan_daftar_bab(): void
    {
        $this->get('/materi/minna-no-nihongo/buku-1')
            ->assertOk()
            ->assertSee('Perkenalan Diri')
            ->assertSee('Kata Tunjuk Benda');
    }

    public function test_halaman_bab_menampilkan_kosakata_dan_tata_bahasa(): void
    {
        $this->get('/materi/minna-no-nihongo/buku-1/bab-1')
            ->assertOk()
            ->assertSee('がくせい')
            ->assertSee('Pelajar, mahasiswa')
            ->assertSee('N1 は N2 です。');
    }

    public function test_setiap_bab_yang_terbuka_dapat_diakses(): void
    {
        $babTerbuka = Chapter::where('is_available', true)->get();

        // Buku I dan Buku II masing-masing 25 bab
        $this->assertSame(50, $babTerbuka->count());

        foreach ($babTerbuka as $chapter) {
            $this->get(route('materi.chapter', [
                'course' => 'minna-no-nihongo',
                'book' => $chapter->book->slug,
                'chapter' => $chapter->slug,
            ]))->assertOk();
        }
    }

    public function test_bab_yang_belum_dibuka_mengembalikan_404(): void
    {
        // Seluruh bab Buku I sudah terbuka, jadi satu bab
        // ditutup lebih dulu untuk menguji penjagaannya.
        Chapter::where('chapter_number', 5)
            ->firstOrFail()
            ->update(['is_available' => false]);

        $this->get('/materi/minna-no-nihongo/buku-1/bab-5')
            ->assertNotFound();
    }

    public function test_buku_yang_belum_dibuka_mengembalikan_404(): void
    {
        // Kedua buku sudah terbuka, jadi satu buku ditutup
        // lebih dulu untuk menguji penjagaannya.
        Book::where('volume', 2)
            ->firstOrFail()
            ->update(['is_available' => false]);

        $this->get('/materi/minna-no-nihongo/buku-2')
            ->assertNotFound();

        // Babnya pun ikut tertutup
        $this->get('/materi/minna-no-nihongo/buku-2/bab-26')
            ->assertNotFound();
    }

    public function test_buku_dua_menampilkan_bab_lanjutan(): void
    {
        $this->get('/materi/minna-no-nihongo/buku-2')
            ->assertOk()
            ->assertSee('Bab 26')
            ->assertSee('Bab 50')
            ->assertDontSee('Bab 1 —');
    }

    public function test_bab_tidak_dapat_diakses_lewat_buku_yang_salah(): void
    {
        // bab-26 milik Buku II, tidak boleh muncul di bawah Buku I
        $this->get('/materi/minna-no-nihongo/buku-1/bab-26')
            ->assertNotFound();
    }

    public function test_jalur_jlpt_memakai_halaman_persiapan(): void
    {
        // Bukan daftar buku, melainkan daftar periksa per bagian
        $this->get('/materi/jlpt-n5')
            ->assertOk()
            ->assertSee('Persiapan JLPT N5')
            ->assertSee('Daftar Periksa N5')
            ->assertSee('Moji')
            ->assertSee('Goi')
            ->assertSee('Bunpou')
            ->assertSee('Dokkai')
            ->assertSee('Choukai');
    }

    public function test_jalur_yang_belum_tersedia_mengembalikan_404(): void
    {
        $this->assertFalse(
            Course::where('slug', 'jlpt-n3')->firstOrFail()->is_available
        );

        $this->get('/materi/jlpt-n3')->assertNotFound();
    }

    public function test_jalur_yang_belum_tersedia_tidak_ikut_didaftar(): void
    {
        $this->get('/materi')
            ->assertOk()
            ->assertSee('JLPT N5')
            ->assertSee('JLPT N4')
            // Tingkat yang masih kosong tidak dijanjikan
            ->assertDontSee('JLPT N3')
            ->assertDontSee('JLPT N1');
    }

    public function test_kunci_jawaban_tidak_ikut_terkirim_ke_halaman(): void
    {
        $this->get('/materi/minna-no-nihongo/buku-1/bab-1')
            ->assertOk()
            ->assertDontSee('answer_index')
            ->assertDontSee('answer_text')
            // Pembahasan baru muncul setelah jawaban diperiksa
            ->assertDontSee('Partikel topik ditulis dengan huruf');
    }
}
