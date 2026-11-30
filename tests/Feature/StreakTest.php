<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Rentetan hari berturut-turut membuka SHIRUBE.
 */
class StreakTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kolom streak sengaja tidak fillable, jadi diisi langsung.
     */
    private function pengguna(?string $tanggal, int $streak = 0): User
    {
        $user = User::factory()->create();

        $user->aktif_terakhir = $tanggal;
        $user->streak_hari = $streak;
        $user->streak_terpanjang = $streak;
        $user->save();

        return $user;
    }

    public function test_kunjungan_pertama_memulai_rentetan(): void
    {
        $user = $this->pengguna(null);

        $this->actingAs($user)->get('/progres')->assertOk();

        $user->refresh();

        $this->assertSame(1, $user->streak_hari);
        $this->assertSame(1, $user->streak_terpanjang);
        $this->assertTrue($user->aktif_terakhir->isToday());
    }

    public function test_membuka_dua_halaman_sehari_tetap_dihitung_sekali(): void
    {
        $user = $this->pengguna(null);

        $this->actingAs($user)->get('/progres')->assertOk();
        $this->actingAs($user)->get('/kuis')->assertOk();
        $this->actingAs($user)->get('/kana')->assertOk();

        $this->assertSame(1, $user->fresh()->streak_hari);
    }

    public function test_buka_lagi_keesokan_harinya_menambah_rentetan(): void
    {
        $user = $this->pengguna(
            Carbon::yesterday()->toDateString(),
            streak: 4
        );

        $this->actingAs($user)->get('/progres')->assertOk();

        $user->refresh();

        $this->assertSame(5, $user->streak_hari);
        $this->assertSame(5, $user->streak_terpanjang);
    }

    public function test_bolong_sehari_mengulang_rentetan_dari_satu(): void
    {
        $user = $this->pengguna(
            Carbon::now()->subDays(3)->toDateString(),
            streak: 9
        );

        $this->actingAs($user)->get('/progres')->assertOk();

        $user->refresh();

        $this->assertSame(1, $user->streak_hari);

        // Rekor lamanya tetap tersimpan
        $this->assertSame(9, $user->streak_terpanjang);
    }

    public function test_pengiriman_formulir_tidak_ikut_dihitung(): void
    {
        $user = $this->pengguna(null);

        $this->actingAs($user)
            ->post('/kuis/mulai', [
                'jenis' => 'moji',
                'sumber' => 'level',
                'arah' => 'kana_romaji',
                'jumlah' => 10,
            ]);

        // Belum pernah membuka halaman, jadi rentetannya belum mulai
        $this->assertSame(0, $user->fresh()->streak_hari);
    }

    public function test_pengunjung_tanpa_akun_tidak_membuat_catatan(): void
    {
        $this->get('/kana')->assertOk();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_rentetan_putus_setelah_lewat_sehari(): void
    {
        $kemarin = $this->pengguna(Carbon::yesterday()->toDateString(), 3);
        $lama = $this->pengguna(Carbon::now()->subDays(5)->toDateString(), 3);

        $this->assertTrue($kemarin->streakHidup());
        $this->assertFalse($lama->streakHidup());
    }

    public function test_halaman_progres_menampilkan_rentetan(): void
    {
        $user = $this->pengguna(
            Carbon::yesterday()->toDateString(),
            streak: 6
        );

        $this->actingAs($user)
            ->get('/progres')
            ->assertOk()
            ->assertSee('7 hari berturut-turut');
    }
}
