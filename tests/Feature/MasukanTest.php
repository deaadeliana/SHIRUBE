<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasukanTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        return $admin;
    }

    /*
    |--------------------------------------------------------------
    | Laporan dari pengguna
    |--------------------------------------------------------------
    */

    public function test_laporan_memerlukan_akun(): void
    {
        $this->get('/laporan')->assertRedirect('/masuk');
        $this->post('/laporan', [])->assertRedirect('/masuk');
    }

    public function test_pengguna_dapat_mengirim_laporan(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/laporan', [
                'kategori' => 'materi',
                'halaman' => 'Bab 7 — Alat dan Pemberian',
                'isi' => 'Arti かします tertulis meminjam, '
                    . 'seharusnya meminjamkan.',
            ])
            ->assertRedirect(route('laporan'));

        $this->assertDatabaseHas('reports', [
            'user_id' => $user->id,
            'kategori' => 'materi',
            'status' => 'baru',
        ]);
    }

    public function test_laporan_terlalu_pendek_ditolak(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/laporan', [
                'kategori' => 'kuis',
                'isi' => 'salah',
            ])
            ->assertSessionHasErrors('isi');

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_pengguna_hanya_melihat_laporannya_sendiri(): void
    {
        $dea = User::factory()->create();
        $lain = User::factory()->create();

        Report::create([
            'user_id' => $dea->id,
            'kategori' => 'materi',
            'isi' => 'Laporan milik Dea tentang bab satu.',
            'status' => 'baru',
        ]);

        $this->actingAs($lain)
            ->get('/laporan')
            ->assertOk()
            ->assertDontSee('Laporan milik Dea tentang bab satu.');

        $this->actingAs($dea)
            ->get('/laporan')
            ->assertOk()
            ->assertSee('Laporan milik Dea tentang bab satu.');
    }

    public function test_admin_dapat_menanggapi_laporan(): void
    {
        $laporan = Report::create([
            'user_id' => User::factory()->create()->id,
            'kategori' => 'kanji',
            'isi' => 'Cara baca kanji ini keliru sekali.',
            'status' => 'baru',
        ]);

        $this->actingAs($this->admin())
            ->patch(route('admin.laporan.update', $laporan), [
                'status' => 'selesai',
                'catatan' => 'Sudah diperbaiki, terima kasih.',
            ])
            ->assertRedirect();

        $laporan->refresh();

        $this->assertSame('selesai', $laporan->status);
        $this->assertSame('Sudah diperbaiki, terima kasih.', $laporan->catatan);
    }

    public function test_tanggapan_admin_terlihat_oleh_pelapor(): void
    {
        $user = User::factory()->create();

        Report::create([
            'user_id' => $user->id,
            'kategori' => 'kuis',
            'isi' => 'Kunci jawaban soal nomor tiga kelihatannya salah.',
            'status' => 'selesai',
            'catatan' => 'Sudah kami betulkan.',
        ]);

        $this->actingAs($user)
            ->get('/laporan')
            ->assertOk()
            ->assertSee('Sudah kami betulkan.')
            ->assertSee('Selesai');
    }

    public function test_pengguna_biasa_tidak_dapat_membuka_laporan_admin(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/laporan')
            ->assertForbidden();
    }

    /*
    |--------------------------------------------------------------
    | Testimoni
    |--------------------------------------------------------------
    */

    public function test_halaman_testimoni_lama_diarahkan_ke_profil(): void
    {
        // Testimoni kini diurus dari halaman profil
        $this->get('/testimoni')->assertRedirect('/profil');
    }

    public function test_testimoni_tayang_muncul_untuk_pengunjung_di_beranda(): void
    {
        Testimonial::create([
            'user_id' => User::factory()->create(['name' => 'Rina'])->id,
            'rating' => 5,
            'isi' => 'Belajar kanji jadi tidak menakutkan lagi.',
            'is_published' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Belajar kanji jadi tidak menakutkan lagi.')
            ->assertSee('Rina');
    }

    public function test_formulir_testimoni_ada_di_profil(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/profil')
            ->assertOk()
            ->assertSee('Tulis Testimoni')
            ->assertSee('Kirim Testimoni');
    }

    public function test_testimoni_sendiri_muncul_di_profil(): void
    {
        $user = User::factory()->create();

        Testimonial::create([
            'user_id' => $user->id,
            'rating' => 4,
            'isi' => 'Kuis polanya membantu sekali saat mengulang bab.',
            'is_published' => false,
        ]);

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertSee('Testimonimu')
            ->assertSee('Kuis polanya membantu sekali saat mengulang bab.')
            ->assertSee('menunggu ditinjau pengelola');
    }

    public function test_testimoni_pengguna_lain_muncul_di_profil(): void
    {
        $dea = User::factory()->create(['name' => 'Dea']);
        $rina = User::factory()->create(['name' => 'Rina']);
        $budi = User::factory()->create(['name' => 'Budi']);

        Testimonial::create([
            'user_id' => $rina->id,
            'rating' => 5,
            'isi' => 'Cerita Rina yang sudah ditinjau pengelola.',
            'is_published' => true,
        ]);

        // Milik Budi belum ditinjau, jadi tidak boleh tampil
        Testimonial::create([
            'user_id' => $budi->id,
            'rating' => 3,
            'isi' => 'Cerita Budi yang belum ditinjau pengelola.',
            'is_published' => false,
        ]);

        $this->actingAs($dea)
            ->get('/profil')
            ->assertOk()
            ->assertSee('Cerita Pengguna Lain')
            ->assertSee('Cerita Rina yang sudah ditinjau pengelola.')
            ->assertSee('Rina')
            ->assertDontSee('Cerita Budi yang belum ditinjau pengelola.');
    }

    public function test_testimoni_sendiri_tidak_diulang_di_bagian_pengguna_lain(): void
    {
        $dea = User::factory()->create(['name' => 'Dea']);

        Testimonial::create([
            'user_id' => $dea->id,
            'rating' => 5,
            'isi' => 'Cerita Dea sendiri yang sudah tayang.',
            'is_published' => true,
        ]);

        $halaman = $this->actingAs($dea)->get('/profil');

        $halaman->assertOk()
            ->assertSee('Testimonimu')
            // Tidak ada pengguna lain, jadi bagian itu disembunyikan
            ->assertDontSee('Cerita Pengguna Lain');

        // Muncul dua kali: pada kartu dan di dalam kolom isian
        // formulir ubah, bukan karena terulang di bagian lain.
        $this->assertSame(
            2,
            substr_count(
                $halaman->getContent(),
                'Cerita Dea sendiri yang sudah tayang.'
            )
        );
    }

    public function test_profil_mengajak_menulis_testimoni_bila_belum_ada(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/profil')
            ->assertOk()
            ->assertSee('Kamu belum menulis testimoni');
    }

    public function test_pengguna_dapat_menulis_testimoni(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/profil/testimoni', [
                'rating' => 5,
                'isi' => 'Materinya runtut dan kuis kanjinya sangat membantu.',
            ])
            ->assertRedirect(route('profil') . '#testimoni');

        $this->assertDatabaseHas('testimonials', [
            'user_id' => $user->id,
            'rating' => 5,
            // Belum tayang sebelum ditinjau
            'is_published' => false,
        ]);
    }

    public function test_satu_pengguna_hanya_punya_satu_testimoni(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/profil/testimoni', [
            'rating' => 4,
            'isi' => 'Awalnya bingung, lama-lama jadi terbiasa.',
        ]);

        $this->actingAs($user)->post('/profil/testimoni', [
            'rating' => 5,
            'isi' => 'Setelah sebulan, sekarang sudah hafal banyak kanji.',
        ]);

        $this->assertDatabaseCount('testimonials', 1);

        $this->assertSame(5, $user->fresh()->testimonial->rating);
    }

    public function test_testimoni_belum_tayang_tidak_muncul_di_beranda(): void
    {
        Testimonial::create([
            'user_id' => User::factory()->create()->id,
            'rating' => 5,
            'isi' => 'Testimoni ini belum ditinjau pengelola.',
            'is_published' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Testimoni ini belum ditinjau pengelola.');
    }

    public function test_admin_dapat_menayangkan_testimoni(): void
    {
        $testimoni = Testimonial::create([
            'user_id' => User::factory()->create(['name' => 'Rina'])->id,
            'rating' => 5,
            'isi' => 'Belajar jadi lebih teratur sejak pakai SHIRUBE.',
            'is_published' => false,
        ]);

        $this->actingAs($this->admin())
            ->patch(route('admin.testimoni.toggle', $testimoni))
            ->assertRedirect();

        $this->assertTrue($testimoni->fresh()->is_published);

        // Setelah ditayangkan, muncul di beranda
        $this->get('/')
            ->assertOk()
            ->assertSee('Belajar jadi lebih teratur sejak pakai SHIRUBE.')
            ->assertSee('Rina');
    }

    public function test_testimoni_yang_diubah_ditinjau_ulang(): void
    {
        $user = User::factory()->create();

        $testimoni = Testimonial::create([
            'user_id' => $user->id,
            'rating' => 5,
            'isi' => 'Testimoni awal yang sudah tayang di beranda.',
            'is_published' => true,
        ]);

        $this->actingAs($user)->post('/profil/testimoni', [
            'rating' => 4,
            'isi' => 'Testimoni yang sudah diubah isinya oleh penulis.',
        ]);

        $this->assertFalse($testimoni->fresh()->is_published);
    }

    /*
    |--------------------------------------------------------------
    | Pemantauan pengguna
    |--------------------------------------------------------------
    */

    public function test_admin_melihat_daftar_pengguna(): void
    {
        User::factory()->create(['name' => 'Rina', 'email' => 'rina@contoh.test']);

        $this->actingAs($this->admin())
            ->get('/admin/pengguna')
            ->assertOk()
            ->assertSee('Pengguna terdaftar')
            ->assertSee('Rina')
            ->assertSee('rina@contoh.test');
    }

    public function test_admin_melihat_progres_satu_pengguna(): void
    {
        $user = User::factory()->create(['name' => 'Rina']);

        $this->actingAs($this->admin())
            ->get(route('admin.pengguna.show', $user))
            ->assertOk()
            ->assertSee('Rina')
            ->assertSee('Bab tuntas')
            ->assertSee('belum mengerjakan latihan bab');
    }

    public function test_pengguna_biasa_tidak_dapat_memantau_pengguna(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/pengguna')
            ->assertForbidden();
    }
}
