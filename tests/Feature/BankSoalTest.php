<?php

namespace Tests\Feature;

use App\Models\JlptQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bank soal JLPT: soal karangan bergaya ujian.
 */
class BankSoalTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        return $admin;
    }

    private function soal(array $ubah = []): JlptQuestion
    {
        return JlptQuestion::create(array_merge([
            'level' => 'n5',
            'bagian' => 'bunpou',
            'instruksi' => 'Pilih kata yang tepat.',
            'question' => 'わたしは まいあさ コーヒー ＿ のみます。',
            'options' => ['を', 'が', 'に', 'で'],
            'answer_index' => 0,
            'explanation' => 'Partikel を menandai objek.',
            'is_published' => true,
            'sort_order' => 1,
        ], $ubah));
    }

    /*
    |--------------------------------------------------------------
    | Pengelolaan
    |--------------------------------------------------------------
    */

    public function test_pengguna_biasa_tidak_dapat_membuka_bank_soal(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/bank')
            ->assertForbidden();
    }

    public function test_admin_dapat_menulis_soal(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.bank.store'), [
                'level' => 'n5',
                'bagian' => 'goi',
                'question' => 'つくえの うえに ほんが ＿ あります。',
                'pilihan' => [0 => 'いちまい', 1 => 'いっさつ', 2 => '', 3 => ''],
                'answer_index' => 1,
                'sort_order' => 0,
                'is_published' => '1',
            ])
            ->assertRedirect();

        $soal = JlptQuestion::firstOrFail();

        // Kolom kosong dibuang dan kunci ikut bergeser
        $this->assertSame(['いちまい', 'いっさつ'], $soal->options);
        $this->assertSame('いっさつ', $soal->jawaban());
    }

    public function test_kunci_pada_kolom_kosong_ditolak(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.bank.store'), [
                'level' => 'n5',
                'bagian' => 'goi',
                'question' => 'Soal dengan kunci kosong',
                'pilihan' => [0 => 'satu', 1 => 'dua', 2 => '', 3 => ''],
                'answer_index' => 3,
                'sort_order' => 0,
            ])
            ->assertSessionHasErrors('answer_index');

        $this->assertDatabaseCount('jlpt_questions', 0);
    }

    public function test_bagian_dokkai_tidak_diterima_di_bank(): void
    {
        // Dokkai perlu bahan bacaan, jadi tempatnya bukan di sini
        $this->actingAs($this->admin())
            ->post(route('admin.bank.store'), [
                'level' => 'n5',
                'bagian' => 'dokkai',
                'question' => 'Soal bacaan',
                'pilihan' => [0 => 'a', 1 => 'b'],
                'answer_index' => 0,
                'sort_order' => 0,
            ])
            ->assertSessionHasErrors('bagian');
    }

    public function test_admin_dapat_menarik_soal_dari_kuis(): void
    {
        $soal = $this->soal();

        $this->actingAs($this->admin())
            ->patch(route('admin.bank.toggle', $soal))
            ->assertRedirect();

        $this->assertFalse($soal->fresh()->is_published);
    }

    public function test_daftar_disaring_per_tingkat_dan_bagian(): void
    {
        $this->soal(['question' => 'Soal bunpou N5']);
        $this->soal([
            'bagian' => 'goi',
            'question' => 'Soal goi N5',
        ]);
        $this->soal([
            'level' => 'n4',
            'question' => 'Soal bunpou N4',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.bank.index', [
                'level' => 'n5',
                'bagian' => 'bunpou',
            ]))
            ->assertOk()
            ->assertSee('Soal bunpou N5')
            ->assertDontSee('Soal goi N5')
            ->assertDontSee('Soal bunpou N4');
    }

    /*
    |--------------------------------------------------------------
    | Dipakai di kuis
    |--------------------------------------------------------------
    */

    public function test_kuis_dapat_mengambil_dari_bank_soal(): void
    {
        $this->soal();

        $this->post('/kuis/mulai', [
            'jenis' => 'pola',
            'sumber' => 'bank',
            'level' => 'n5',
            'arah' => 'pola',
            'jumlah' => 5,
        ])->assertRedirect(route('kuis.main'));

        $sesi = session('kuis.sesi');

        $this->assertCount(1, $sesi['soal']);
        $this->assertStringContainsString('Bank Soal N5', $sesi['sumber']);

        $soal = $sesi['soal'][0];

        // Instruksi ikut dibawa bersama pertanyaannya
        $this->assertStringContainsString('Pilih kata yang tepat.', $soal['prompt']);

        // Pilihan jawabannya persis seperti yang ditulis pengelola
        $this->assertSame(['を', 'が', 'に', 'で'], $soal['pilihan']);
        $this->assertSame('を', $soal['pilihan'][$soal['kunci']]);
    }

    public function test_soal_yang_ditarik_tidak_masuk_kuis(): void
    {
        $this->soal(['is_published' => false]);

        $this->post('/kuis/mulai', [
            'jenis' => 'pola',
            'sumber' => 'bank',
            'level' => 'n5',
            'arah' => 'pola',
            'jumlah' => 5,
        ])->assertSessionHasErrors('jumlah');
    }

    public function test_satu_soal_sudah_cukup_untuk_memulai(): void
    {
        // Soal karangan membawa pilihannya sendiri, jadi tidak
        // perlu empat butir untuk merakit pengecoh.
        $this->soal();

        $this->post('/kuis/mulai', [
            'jenis' => 'pola',
            'sumber' => 'bank',
            'level' => 'n5',
            'arah' => 'pola',
            'jumlah' => 10,
        ])->assertRedirect(route('kuis.main'));
    }

    public function test_bank_soal_muncul_di_halaman_tingkat_jlpt(): void
    {
        $this->seed(\Database\Seeders\CourseSeeder::class);

        $this->soal(['bagian' => 'goi']);
        $this->soal(['bagian' => 'goi', 'question' => 'Soal kedua']);

        $this->get('/materi/jlpt-n5')
            ->assertOk()
            ->assertSee('2 soal ujian')
            ->assertSee('Soal Ujian');
    }

    public function test_pilihan_sumber_bank_tampil_di_halaman_kuis(): void
    {
        $this->get('/kuis')
            ->assertOk()
            ->assertSee('Bank Soal JLPT');
    }

    /*
    |--------------------------------------------------------------
    | Impor banyak soal sekaligus
    |--------------------------------------------------------------
    */

    public function test_impor_membaca_beberapa_soal_sekaligus(): void
    {
        $teks = <<<'TEKS'
        > Pilih kata yang tepat.
        わたしは まいあさ コーヒー ＿ のみます。
        *を
        が
        に
        で
        # Partikel を menandai objek.

        つくえの うえに ほんが ＿ あります。
        いちまい
        *いっさつ
        いっぽん
        TEKS;

        $this->actingAs($this->admin())
            ->post(route('admin.bank.impor'), [
                'level' => 'n5',
                'bagian' => 'bunpou',
                'teks' => $teks,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('jlpt_questions', 2);

        $satu = JlptQuestion::orderBy('sort_order')->first();

        $this->assertSame('Pilih kata yang tepat.', $satu->instruksi);
        $this->assertSame(['を', 'が', 'に', 'で'], $satu->options);
        $this->assertSame('を', $satu->jawaban());
        $this->assertSame('Partikel を menandai objek.', $satu->explanation);

        $dua = JlptQuestion::orderBy('sort_order')->skip(1)->first();

        $this->assertNull($dua->instruksi);
        $this->assertSame('いっさつ', $dua->jawaban());
    }

    public function test_impor_menolak_soal_tanpa_kunci(): void
    {
        $teks = "Soal tanpa tanda bintang\nsatu\ndua";

        $this->actingAs($this->admin())
            ->post(route('admin.bank.impor'), [
                'level' => 'n5',
                'bagian' => 'goi',
                'teks' => $teks,
            ])
            ->assertSessionHasErrors('teks');

        $this->assertDatabaseCount('jlpt_questions', 0);
    }

    public function test_impor_menolak_soal_dengan_satu_pilihan(): void
    {
        $teks = "Soal kurang pilihan\n*satu";

        $this->actingAs($this->admin())
            ->post(route('admin.bank.impor'), [
                'level' => 'n5',
                'bagian' => 'goi',
                'teks' => $teks,
            ])
            ->assertSessionHasErrors('teks');

        // Tidak ada yang tersimpan sebagian
        $this->assertDatabaseCount('jlpt_questions', 0);
    }

    public function test_impor_melanjutkan_nomor_urut_yang_sudah_ada(): void
    {
        $this->soal(['sort_order' => 7]);

        $this->actingAs($this->admin())
            ->post(route('admin.bank.impor'), [
                'level' => 'n5',
                'bagian' => 'bunpou',
                'teks' => "Soal baru\n*betul\nsalah",
            ])
            ->assertRedirect();

        $baru = JlptQuestion::where('question', 'Soal baru')->firstOrFail();

        $this->assertSame(8, $baru->sort_order);
    }
}
