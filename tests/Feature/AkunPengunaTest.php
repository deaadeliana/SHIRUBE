<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AkunPengunaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengunjung_dapat_membuka_halaman_daftar_dan_masuk(): void
    {
        $this->get('/daftar')->assertOk()->assertSee('Buat Akun Baru');
        $this->get('/masuk')->assertOk()->assertSee('Masuk ke Akunmu');
    }

    public function test_pengunjung_dapat_mendaftar(): void
    {
        $this->post('/daftar', [
            'name' => 'Dea',
            'email' => 'dea@contoh.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('progres'));

        $this->assertDatabaseHas('users', [
            'email' => 'dea@contoh.test',
        ]);

        $this->assertAuthenticated();
    }

    public function test_akun_baru_tidak_pernah_menjadi_admin(): void
    {
        // Meskipun is_admin ikut dikirim, nilainya harus diabaikan
        $this->post('/daftar', [
            'name' => 'Penyusup',
            'email' => 'penyusup@contoh.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'is_admin' => 1,
        ]);

        $user = User::where('email', 'penyusup@contoh.test')->firstOrFail();

        $this->assertFalse((bool) $user->is_admin);

        $this->actingAs($user)->get('/admin/materi')->assertForbidden();
    }

    public function test_pendaftaran_menolak_email_yang_sudah_dipakai(): void
    {
        User::factory()->create(['email' => 'dea@contoh.test']);

        $this->post('/daftar', [
            'name' => 'Dea Lain',
            'email' => 'dea@contoh.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pendaftaran_menolak_kata_sandi_lemah(): void
    {
        $this->post('/daftar', [
            'name' => 'Dea',
            'email' => 'dea@contoh.test',
            'password' => 'abc',
            'password_confirmation' => 'abc',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_pengguna_dapat_masuk_dan_keluar(): void
    {
        User::factory()->create([
            'email' => 'dea@contoh.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->post('/masuk', [
            'email' => 'dea@contoh.test',
            'password' => 'rahasia123',
        ])->assertRedirect(route('progres'));

        $this->assertAuthenticated();

        $this->post('/keluar')->assertRedirect(route('beranda'));

        $this->assertGuest();
    }

    public function test_kata_sandi_salah_ditolak(): void
    {
        User::factory()->create([
            'email' => 'dea@contoh.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->post('/masuk', [
            'email' => 'dea@contoh.test',
            'password' => 'salah-sekali',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /**
     * Membuat satu akun administrator untuk pengujian.
     */
    private function buatAdmin(): User
    {
        $admin = User::factory()->create([
            'email' => 'admin@contoh.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $admin->is_admin = true;
        $admin->save();

        return $admin;
    }

    public function test_formulir_masuk_menyediakan_pilihan_peran(): void
    {
        $this->get('/masuk')
            ->assertOk()
            ->assertSee('Pengguna')
            ->assertSee('Administrator');
    }

    public function test_admin_yang_memilih_peran_admin_masuk_ke_panel(): void
    {
        $this->buatAdmin();

        $this->post('/masuk', [
            'email' => 'admin@contoh.test',
            'password' => 'rahasia123',
            'peran' => 'admin',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_admin_tetap_bisa_masuk_sebagai_pengguna_biasa(): void
    {
        $this->buatAdmin();

        $this->post('/masuk', [
            'email' => 'admin@contoh.test',
            'password' => 'rahasia123',
            'peran' => 'pengguna',
        ])->assertRedirect(route('progres'));
    }

    public function test_akun_biasa_ditolak_di_pintu_admin(): void
    {
        User::factory()->create([
            'email' => 'dea@contoh.test',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->post('/masuk', [
            'email' => 'dea@contoh.test',
            'password' => 'rahasia123',
            'peran' => 'admin',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_tautan_lama_admin_login_dialihkan(): void
    {
        $this->get('/admin/login')
            ->assertRedirect('/masuk?peran=admin');
    }

    public function test_pendaftaran_hanya_untuk_pembelajar(): void
    {
        // Tidak ada pilihan peran di formulir pendaftaran
        $this->get('/daftar')
            ->assertOk()
            ->assertDontSee('name="peran"', false);
    }

    public function test_pengguna_yang_sudah_masuk_tidak_melihat_formulir_lagi(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/masuk')
            ->assertRedirect(route('progres'));
    }

    public function test_halaman_progres_memerlukan_akun(): void
    {
        $this->get('/progres')->assertRedirect('/masuk');
    }
}
