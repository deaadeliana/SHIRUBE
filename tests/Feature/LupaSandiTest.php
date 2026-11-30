<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PemulihanSandi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Pemulihan kata sandi lewat tautan email.
 */
class LupaSandiTest extends TestCase
{
    use RefreshDatabase;

    public function test_formulir_lupa_sandi_terbuka(): void
    {
        $this->get('/lupa-sandi')
            ->assertOk()
            ->assertSee('Lupa Kata Sandi');
    }

    public function test_tautan_dari_halaman_masuk(): void
    {
        $this->get('/masuk')
            ->assertOk()
            ->assertSee('Lupa kata sandi?')
            ->assertSee(route('sandi.minta'));
    }

    public function test_tautan_pemulihan_dikirim_ke_email_terdaftar(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'dea@contoh.test']);

        $this->post('/lupa-sandi', ['email' => 'dea@contoh.test'])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, PemulihanSandi::class);
    }

    public function test_email_asing_tidak_membocorkan_akun(): void
    {
        Notification::fake();

        // Pesannya sama persis dengan email terdaftar, supaya
        // tidak bisa dipakai menebak akun yang ada.
        $this->post('/lupa-sandi', ['email' => 'bukan@contoh.test'])
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_email_kosong_ditolak(): void
    {
        $this->post('/lupa-sandi', ['email' => ''])
            ->assertSessionHasErrors('email');
    }

    public function test_kata_sandi_dapat_diganti_dengan_token_sah(): void
    {
        $user = User::factory()->create([
            'email' => 'dea@contoh.test',
            'password' => Hash::make('sandiLama123'),
        ]);

        $token = Password::createToken($user);

        $this->post('/atur-sandi', [
            'token' => $token,
            'email' => 'dea@contoh.test',
            'password' => 'sandiBaru456',
            'password_confirmation' => 'sandiBaru456',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertTrue(
            Hash::check('sandiBaru456', $user->fresh()->password)
        );
    }

    public function test_token_palsu_ditolak(): void
    {
        $user = User::factory()->create([
            'email' => 'dea@contoh.test',
            'password' => Hash::make('sandiLama123'),
        ]);

        $this->post('/atur-sandi', [
            'token' => 'token-karangan',
            'email' => 'dea@contoh.test',
            'password' => 'sandiBaru456',
            'password_confirmation' => 'sandiBaru456',
        ])->assertSessionHasErrors('email');

        // Kata sandinya tidak berubah
        $this->assertTrue(
            Hash::check('sandiLama123', $user->fresh()->password)
        );
    }

    public function test_token_hanya_berlaku_sekali(): void
    {
        $user = User::factory()->create(['email' => 'dea@contoh.test']);

        $token = Password::createToken($user);

        $kirim = fn () => $this->post('/atur-sandi', [
            'token' => $token,
            'email' => 'dea@contoh.test',
            'password' => 'sandiBaru456',
            'password_confirmation' => 'sandiBaru456',
        ]);

        $kirim()->assertRedirect(route('login'));

        $kirim()->assertSessionHasErrors('email');
    }

    public function test_kata_sandi_baru_harus_cukup_kuat(): void
    {
        $user = User::factory()->create(['email' => 'dea@contoh.test']);

        $token = Password::createToken($user);

        // Terlalu pendek dan tanpa angka
        $this->post('/atur-sandi', [
            'token' => $token,
            'email' => 'dea@contoh.test',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');
    }

    public function test_ulangan_kata_sandi_harus_sama(): void
    {
        $user = User::factory()->create(['email' => 'dea@contoh.test']);

        $this->post('/atur-sandi', [
            'token' => Password::createToken($user),
            'email' => 'dea@contoh.test',
            'password' => 'sandiBaru456',
            'password_confirmation' => 'sandiLain789',
        ])->assertSessionHasErrors('password');
    }

    public function test_pengguna_yang_sudah_masuk_tidak_perlu_halaman_ini(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/lupa-sandi')
            ->assertRedirect();
    }
}
