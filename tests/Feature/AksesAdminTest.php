<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Panel admin harus tertutup rapat bagi pembelajar biasa,
 * termasuk tautannya di navigasi.
 */
class AksesAdminTest extends TestCase
{
    use RefreshDatabase;

    public static function halamanAdmin(): array
    {
        return [
            'dashboard' => ['/admin'],
            'materi' => ['/admin/materi'],
            'kanji' => ['/admin/kanji'],
            'pustaka' => ['/admin/pustaka'],
            'pengguna' => ['/admin/pengguna'],
            'laporan' => ['/admin/laporan'],
            'testimoni' => ['/admin/testimoni'],
        ];
    }

    #[DataProvider('halamanAdmin')]
    public function test_pengguna_biasa_ditolak(string $url): void
    {
        $this->actingAs(User::factory()->create())
            ->get($url)
            ->assertForbidden();
    }

    #[DataProvider('halamanAdmin')]
    public function test_pengunjung_diminta_masuk(string $url): void
    {
        $this->get($url)->assertRedirect('/masuk');
    }

    public function test_tautan_admin_tersembunyi_dari_pengguna_biasa(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/materi')
            ->assertOk()
            ->assertDontSee('/admin')
            ->assertDontSee('>Admin<', false);
    }

    public function test_tautan_admin_muncul_untuk_admin(): void
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        $this->actingAs($admin)
            ->get('/materi')
            ->assertOk()
            ->assertSee('/admin');
    }

    public function test_peran_admin_tidak_dapat_diberikan_lewat_pendaftaran(): void
    {
        $this->post('/daftar', [
            'name' => 'Penyusup',
            'email' => 'penyusup@contoh.test',
            'password' => 'rahasia12345',
            'password_confirmation' => 'rahasia12345',
            'is_admin' => 1,
        ]);

        $this->assertFalse(
            User::firstWhere('email', 'penyusup@contoh.test')?->is_admin ?? true
        );
    }
}
