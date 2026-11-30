<?php

namespace Tests\Feature;

use App\Models\LibraryBook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PustakaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        return $admin;
    }

    private function buku(array $atribut = []): LibraryBook
    {
        return LibraryBook::create(array_merge([
            'title' => 'Ringkasan Tata Bahasa N5',
            'author' => 'Tim SHIRUBE',
            'description' => 'Rangkuman pola kalimat dasar.',
            'category' => 'tata-bahasa',
            'level' => 'n5',
            'file_path' => 'pustaka/contoh.pdf',
            'file_name' => 'contoh.pdf',
            'file_size' => 2048,
            'file_mime' => 'application/pdf',
            'is_published' => true,
        ], $atribut));
    }

    /*
    |--------------------------------------------------------------
    | Rak pengguna
    |--------------------------------------------------------------
    */

    public function test_perpustakaan_terbuka_untuk_pengunjung(): void
    {
        $this->buku();

        $this->get('/pustaka')
            ->assertOk()
            ->assertSee('Perpustakaan')
            ->assertSee('Ringkasan Tata Bahasa N5')
            ->assertSee('Tim SHIRUBE')
            ->assertSee('JLPT N5');
    }

    public function test_rak_kosong_memberi_keterangan(): void
    {
        $this->get('/pustaka')
            ->assertOk()
            ->assertSee('Rak masih kosong');
    }

    public function test_perpustakaan_hanya_menerima_buku(): void
    {
        // Rekaman choukai menempel pada materi tingkat JLPT,
        // bukan di rak perpustakaan.
        $this->assertSame(['pdf', 'epub'], LibraryBook::EKSTENSI);
    }

    public function test_buku_belum_tayang_tidak_muncul_di_rak(): void
    {
        $this->buku([
            'title' => 'Draf yang belum ditinjau',
            'is_published' => false,
        ]);

        $this->get('/pustaka')
            ->assertOk()
            ->assertDontSee('Draf yang belum ditinjau');
    }

    public function test_rak_dapat_disaring_per_kelompok(): void
    {
        $this->buku(['title' => 'Buku tata bahasa', 'category' => 'tata-bahasa']);
        $this->buku(['title' => 'Kumpulan bacaan', 'category' => 'bacaan']);

        $this->get('/pustaka?kategori=bacaan')
            ->assertOk()
            ->assertSee('Kumpulan bacaan')
            ->assertDontSee('Buku tata bahasa');
    }

    public function test_kumpulan_soal_punya_kelompok_sendiri(): void
    {
        $this->buku([
            'title' => 'Kumpulan Soal JLPT N5',
            'category' => 'bank-soal',
        ]);

        $this->get('/pustaka?kategori=bank-soal')
            ->assertOk()
            ->assertSee('Kumpulan Soal JLPT N5')
            ->assertSee('Bank Soal');
    }

    public function test_berkas_dapat_dibuka_dan_dihitung(): void
    {
        Storage::fake(LibraryBook::DISK);

        Storage::disk(LibraryBook::DISK)->put('pustaka/contoh.pdf', 'isi berkas');

        $book = $this->buku();

        $this->get(route('pustaka.baca', $book))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertSame(1, $book->fresh()->opens);
    }

    public function test_buku_dibaca_di_tempat_tanpa_jalur_unduhan(): void
    {
        Storage::fake(LibraryBook::DISK);

        Storage::disk(LibraryBook::DISK)->put('pustaka/contoh.pdf', 'isi berkas');

        $book = $this->buku();

        // Dikirim untuk dibaca, bukan disimpan
        $this->get(route('pustaka.baca', $book))
            ->assertOk()
            ->assertHeader(
                'content-disposition',
                'inline; filename="contoh.pdf"'
            );

        $this->assertFalse(
            Route::has('pustaka.unduh'),
            'Jalur unduhan seharusnya sudah tidak ada.'
        );

        $this->get('/pustaka')
            ->assertOk()
            ->assertSee('Baca Buku')
            ->assertDontSee('Unduh');
    }

    public function test_berkas_belum_tayang_tidak_dapat_dijangkau(): void
    {
        Storage::fake(LibraryBook::DISK);

        Storage::disk(LibraryBook::DISK)->put('pustaka/contoh.pdf', 'isi berkas');

        $book = $this->buku(['is_published' => false]);

        $this->get(route('pustaka.baca', $book))->assertNotFound();
    }

    /*
    |--------------------------------------------------------------
    | Pengelolaan oleh admin
    |--------------------------------------------------------------
    */

    public function test_pengguna_biasa_tidak_dapat_membuka_pustaka_admin(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/pustaka')
            ->assertForbidden();
    }

    public function test_admin_dapat_mengunggah_buku(): void
    {
        Storage::fake(LibraryBook::DISK);

        $this->actingAs($this->admin())
            ->post(route('admin.pustaka.store'), [
                'title' => 'Kumpulan Soal Bacaan N4',
                'author' => 'Tim SHIRUBE',
                'category' => 'bacaan',
                'level' => 'n4',
                'description' => 'Bacaan pendek beserta pertanyaannya.',
                'berkas' => UploadedFile::fake()->create('bacaan.pdf', 120, 'application/pdf'),
                'is_published' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.pustaka.index'));

        $book = LibraryBook::firstWhere('title', 'Kumpulan Soal Bacaan N4');

        $this->assertNotNull($book);
        $this->assertTrue($book->is_published);
        $this->assertSame('bacaan.pdf', $book->file_name);

        Storage::disk(LibraryBook::DISK)->assertExists($book->file_path);
    }

    #[DataProvider('berkasDitolak')]
    public function test_jenis_berkas_lain_ditolak(string $nama, string $mime): void
    {
        Storage::fake(LibraryBook::DISK);

        $this->actingAs($this->admin())
            ->post(route('admin.pustaka.store'), [
                'title' => 'Berkas keliru',
                'category' => 'lainnya',
                'berkas' => UploadedFile::fake()->create($nama, 10, $mime),
                'sort_order' => 0,
            ])
            ->assertSessionHasErrors('berkas');

        $this->assertDatabaseCount('library_books', 0);
    }

    public static function berkasDitolak(): array
    {
        return [
            'program' => ['catatan.exe', 'application/octet-stream'],
            // Audio choukai bukan isi perpustakaan
            'audio' => ['choukai.mp3', 'audio/mpeg'],
        ];
    }

    public function test_admin_dapat_mengganti_berkas_dan_yang_lama_dibuang(): void
    {
        Storage::fake(LibraryBook::DISK);

        Storage::disk(LibraryBook::DISK)->put('pustaka/contoh.pdf', 'isi lama');

        $book = $this->buku();

        $this->actingAs($this->admin())
            ->put(route('admin.pustaka.update', $book), [
                'title' => 'Ringkasan Tata Bahasa N5 (revisi)',
                'category' => 'tata-bahasa',
                'level' => 'n5',
                'berkas' => UploadedFile::fake()->create('revisi.pdf', 80, 'application/pdf'),
                'is_published' => '1',
                'sort_order' => 0,
            ])
            ->assertRedirect(route('admin.pustaka.index'));

        $book->refresh();

        $this->assertSame('revisi.pdf', $book->file_name);

        Storage::disk(LibraryBook::DISK)->assertExists($book->file_path);
        Storage::disk(LibraryBook::DISK)->assertMissing('pustaka/contoh.pdf');
    }

    public function test_berkas_lama_tetap_bila_tidak_diunggah_ulang(): void
    {
        Storage::fake(LibraryBook::DISK);

        Storage::disk(LibraryBook::DISK)->put('pustaka/contoh.pdf', 'isi lama');

        $book = $this->buku();

        $this->actingAs($this->admin())
            ->put(route('admin.pustaka.update', $book), [
                'title' => 'Judul baru saja',
                'category' => 'tata-bahasa',
                'is_published' => '1',
                'sort_order' => 0,
            ])
            ->assertRedirect(route('admin.pustaka.index'));

        $book->refresh();

        $this->assertSame('Judul baru saja', $book->title);
        $this->assertSame('pustaka/contoh.pdf', $book->file_path);

        Storage::disk(LibraryBook::DISK)->assertExists('pustaka/contoh.pdf');
    }

    public function test_admin_dapat_menayangkan_dan_menyembunyikan(): void
    {
        $book = $this->buku(['is_published' => false]);

        $this->actingAs($this->admin())
            ->patch(route('admin.pustaka.toggle', $book))
            ->assertRedirect();

        $this->assertTrue($book->fresh()->is_published);

        $this->actingAs($this->admin())
            ->patch(route('admin.pustaka.toggle', $book))
            ->assertRedirect();

        $this->assertFalse($book->fresh()->is_published);
    }

    public function test_menghapus_buku_ikut_membuang_berkasnya(): void
    {
        Storage::fake(LibraryBook::DISK);

        Storage::disk(LibraryBook::DISK)->put('pustaka/contoh.pdf', 'isi berkas');
        Storage::disk(LibraryBook::DISK)->put('pustaka/sampul/contoh.jpg', 'gambar');

        $book = $this->buku(['cover_path' => 'pustaka/sampul/contoh.jpg']);

        $this->actingAs($this->admin())
            ->delete(route('admin.pustaka.destroy', $book))
            ->assertRedirect(route('admin.pustaka.index'));

        $this->assertDatabaseCount('library_books', 0);

        Storage::disk(LibraryBook::DISK)->assertMissing('pustaka/contoh.pdf');
        Storage::disk(LibraryBook::DISK)->assertMissing('pustaka/sampul/contoh.jpg');
    }

    public function test_admin_melihat_daftar_koleksi(): void
    {
        $this->buku(['title' => 'Buku yang sudah tayang']);
        $this->buku([
            'title' => 'Buku yang belum tayang',
            'is_published' => false,
        ]);

        $this->actingAs($this->admin())
            ->get('/admin/pustaka')
            ->assertOk()
            ->assertSee('Koleksi Perpustakaan')
            // Admin melihat keduanya, tayang maupun belum
            ->assertSee('Buku yang sudah tayang')
            ->assertSee('Buku yang belum tayang')
            ->assertSee('Belum tayang');
    }
}
