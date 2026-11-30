<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(): User
    {
        return User::factory()->create([
            'name' => 'Dea',
            'email' => 'dea@contoh.test',
            'password' => Hash::make('rahasia123'),
        ]);
    }

    public function test_profil_memerlukan_akun(): void
    {
        $this->get('/profil')->assertRedirect('/masuk');
    }

    public function test_profil_menampilkan_data_akun(): void
    {
        $this->actingAs($this->pengguna())
            ->get('/profil')
            ->assertOk()
            ->assertSee('Dea')
            ->assertSee('dea@contoh.test')
            ->assertSee('Data Diri')
            ->assertSee('Kata Sandi');
    }

    public function test_tautan_profil_muncul_di_navigasi(): void
    {
        $this->actingAs($this->pengguna())
            ->get('/')
            ->assertOk()
            ->assertSee('href="' . route('profil') . '"', false);
    }

    public function test_pengguna_dapat_mengubah_nama_dan_email(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)
            ->patch('/profil', [
                'name' => 'Dea Adeliana',
                'email' => 'dea.baru@contoh.test',
            ])
            ->assertRedirect(route('profil'));

        $user->refresh();

        $this->assertSame('Dea Adeliana', $user->name);
        $this->assertSame('dea.baru@contoh.test', $user->email);
    }

    public function test_email_yang_dipakai_akun_lain_ditolak(): void
    {
        User::factory()->create(['email' => 'lain@contoh.test']);

        $user = $this->pengguna();

        $this->actingAs($user)
            ->patch('/profil', [
                'name' => 'Dea',
                'email' => 'lain@contoh.test',
            ])
            ->assertSessionHasErrors('email', null, 'updateProfil');

        $this->assertSame('dea@contoh.test', $user->fresh()->email);
    }

    public function test_mengubah_profil_tidak_bisa_menaikkan_diri_jadi_admin(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)
            ->patch('/profil', [
                'name' => 'Dea',
                'email' => 'dea@contoh.test',
                'is_admin' => 1,
            ]);

        $this->assertFalse((bool) $user->fresh()->is_admin);
    }

    public function test_pengguna_dapat_mengganti_kata_sandi(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)
            ->put('/profil/kata-sandi', [
                'kata_sandi_lama' => 'rahasia123',
                'password' => 'sandibaru456',
                'password_confirmation' => 'sandibaru456',
            ])
            ->assertRedirect(route('profil'));

        $this->assertTrue(
            Hash::check('sandibaru456', $user->fresh()->password)
        );
    }

    public function test_kata_sandi_lama_yang_salah_ditolak(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)
            ->put('/profil/kata-sandi', [
                'kata_sandi_lama' => 'bukan-ini',
                'password' => 'sandibaru456',
                'password_confirmation' => 'sandibaru456',
            ])
            ->assertSessionHasErrors('kata_sandi_lama', null, 'gantiSandi');

        $this->assertTrue(
            Hash::check('rahasia123', $user->fresh()->password)
        );
    }

    public function test_kata_sandi_baru_yang_lemah_ditolak(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)
            ->put('/profil/kata-sandi', [
                'kata_sandi_lama' => 'rahasia123',
                'password' => 'abc',
                'password_confirmation' => 'abc',
            ])
            ->assertSessionHasErrors('password', null, 'gantiSandi');

        $this->assertTrue(
            Hash::check('rahasia123', $user->fresh()->password)
        );
    }

    public function test_konfirmasi_kata_sandi_harus_sama(): void
    {
        $this->actingAs($this->pengguna())
            ->put('/profil/kata-sandi', [
                'kata_sandi_lama' => 'rahasia123',
                'password' => 'sandibaru456',
                'password_confirmation' => 'beda-sekali789',
            ])
            ->assertSessionHasErrors('password', null, 'gantiSandi');
    }
}
