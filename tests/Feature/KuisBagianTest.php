<?php

namespace Tests\Feature;

use App\Models\ComprehensionItem;
use App\Models\Kana;
use App\Models\User;
use Database\Seeders\KanaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Kuis untuk bagian Moji (kana), Dokkai, dan Choukai.
 */
class KuisBagianTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        return $admin;
    }

    /**
     * Bahan dokkai atau choukai yang sudah siap dipakai.
     */
    private function bahan(string $tipe, int $jumlahSoal = 3): ComprehensionItem
    {
        $item = ComprehensionItem::create([
            'type' => $tipe,
            'level' => 'n5',
            'title' => $tipe === 'dokkai'
                ? 'Jadwal Akhir Pekan'
                : 'Percakapan di Stasiun',
            'body' => $tipe === 'dokkai'
                ? 'Teks bacaan contoh untuk latihan pemahaman.'
                : null,
            'audio_path' => $tipe === 'choukai' ? 'choukai/contoh.mp3' : null,
            'audio_name' => $tipe === 'choukai' ? 'contoh.mp3' : null,
            'audio_mime' => $tipe === 'choukai' ? 'audio/mpeg' : null,
            'transcript' => 'Naskah rahasia yang tidak boleh bocor.',
            'is_published' => true,
            'sort_order' => 1,
        ]);

        for ($i = 1; $i <= $jumlahSoal; $i++) {
            $item->questions()->create([
                'question' => "Pertanyaan nomor {$i}?",
                'options' => ['Pilihan A', 'Pilihan B', 'Pilihan C'],
                'answer_index' => 1,
                'explanation' => "Penjelasan nomor {$i}.",
                'sort_order' => $i,
            ]);
        }

        return $item;
    }

    /*
    |--------------------------------------------------------------
    | Moji — kana
    |--------------------------------------------------------------
    */

    public function test_seeder_kana_lengkap_dan_tidak_saling_menimpa(): void
    {
        $this->seed(KanaSeeder::class);

        // 104 huruf untuk tiap aksara
        $this->assertSame(104, Kana::script('hiragana')->count());
        $this->assertSame(104, Kana::script('katakana')->count());

        // Dakuten tidak boleh menimpa huruf dasarnya
        $this->assertSame(
            'ka',
            Kana::script('hiragana')->where('character', 'か')->value('romaji')
        );

        $this->assertSame(
            'ga',
            Kana::script('hiragana')->where('character', 'が')->value('romaji')
        );
    }

    public function test_kuis_kana_menanyakan_huruf_yang_dipilih(): void
    {
        $this->seed(KanaSeeder::class);

        $this->post('/kuis/mulai', [
            'jenis' => 'moji',
            'sumber' => 'level',
            'script' => 'katakana',
            'arah' => 'kana_romaji',
            'jumlah' => 10,
        ])->assertRedirect(route('kuis.main'));

        $sesi = session('kuis.sesi');

        $this->assertCount(10, $sesi['soal']);
        $this->assertStringContainsString('Katakana', $sesi['sumber']);

        $karakter = collect($sesi['soal'])->pluck('prompt');

        $this->assertSame(
            $karakter->count(),
            Kana::script('katakana')->whereIn('character', $karakter)->count(),
            'Ada soal yang hurufnya bukan katakana.'
        );
    }

    public function test_arah_terbalik_menukar_soal_dan_jawaban(): void
    {
        $this->seed(KanaSeeder::class);

        $this->post('/kuis/mulai', [
            'jenis' => 'moji',
            'sumber' => 'level',
            'script' => 'hiragana',
            'arah' => 'romaji_kana',
            'jumlah' => 5,
        ]);

        $soal = session('kuis.sesi')['soal'][0];

        // Pertanyaannya romaji, jawabannya huruf kana
        $this->assertMatchesRegularExpression('/^[a-z]+$/', $soal['prompt']);

        $this->assertMatchesRegularExpression(
            '/\p{Hiragana}/u',
            $soal['pilihan'][$soal['kunci']]
        );
    }

    /*
    |--------------------------------------------------------------
    | Dokkai
    |--------------------------------------------------------------
    */

    public function test_kuis_dokkai_menyertakan_teks_bacaannya(): void
    {
        $this->bahan('dokkai');

        $this->post('/kuis/mulai', [
            'jenis' => 'dokkai',
            'sumber' => 'level',
            'level' => 'n5',
            'arah' => 'dokkai',
            'jumlah' => 5,
        ])->assertRedirect(route('kuis.main'));

        $sesi = session('kuis.sesi');

        $this->assertCount(3, $sesi['soal']);

        $bahan = $sesi['soal'][0]['bahan'];

        $this->assertSame('teks', $bahan['tipe']);
        $this->assertSame('Jadwal Akhir Pekan', $bahan['judul']);

        $this->get('/kuis/main')
            ->assertOk()
            ->assertSee('Teks bacaan contoh untuk latihan pemahaman.');
    }

    public function test_bahan_belum_dipakai_tidak_masuk_kuis(): void
    {
        $this->bahan('dokkai')->update(['is_published' => false]);

        $this->post('/kuis/mulai', [
            'jenis' => 'dokkai',
            'sumber' => 'level',
            'level' => 'n5',
            'arah' => 'dokkai',
            'jumlah' => 5,
        ])->assertSessionHasErrors('jumlah');
    }

    public function test_bahan_tanpa_soal_tidak_masuk_kuis(): void
    {
        $this->bahan('dokkai', jumlahSoal: 0);

        $this->post('/kuis/mulai', [
            'jenis' => 'dokkai',
            'sumber' => 'level',
            'level' => 'n5',
            'arah' => 'dokkai',
            'jumlah' => 5,
        ])->assertSessionHasErrors('jumlah');
    }

    /*
    |--------------------------------------------------------------
    | Choukai
    |--------------------------------------------------------------
    */

    public function test_kuis_choukai_memakai_rekaman(): void
    {
        $item = $this->bahan('choukai');

        $this->post('/kuis/mulai', [
            'jenis' => 'choukai',
            'sumber' => 'level',
            'level' => 'n5',
            'arah' => 'choukai',
            'jumlah' => 5,
        ])->assertRedirect(route('kuis.main'));

        $bahan = session('kuis.sesi')['soal'][0]['bahan'];

        $this->assertSame('audio', $bahan['tipe']);
        $this->assertSame(route('kuis.audio', $item), $bahan['audio']);
    }

    public function test_naskah_rekaman_tidak_dikirim_ke_halaman_kuis(): void
    {
        $this->bahan('choukai');

        $this->post('/kuis/mulai', [
            'jenis' => 'choukai',
            'sumber' => 'level',
            'level' => 'n5',
            'arah' => 'choukai',
            'jumlah' => 5,
        ]);

        // Naskahnya memuat jawaban, jadi tidak boleh ikut terkirim
        $this->get('/kuis/main')
            ->assertOk()
            ->assertDontSee('Naskah rahasia yang tidak boleh bocor.');
    }

    public function test_rekaman_dapat_dialirkan(): void
    {
        Storage::fake(ComprehensionItem::DISK);

        Storage::disk(ComprehensionItem::DISK)
            ->put('choukai/contoh.mp3', 'isi rekaman');

        $item = $this->bahan('choukai');

        $this->get(route('kuis.audio', $item))
            ->assertOk()
            ->assertHeader('content-type', 'audio/mpeg');
    }

    public function test_rekaman_belum_tayang_tidak_dapat_dijangkau(): void
    {
        Storage::fake(ComprehensionItem::DISK);

        Storage::disk(ComprehensionItem::DISK)
            ->put('choukai/contoh.mp3', 'isi rekaman');

        $item = $this->bahan('choukai');
        $item->update(['is_published' => false]);

        $this->get(route('kuis.audio', $item))->assertNotFound();
    }

    /*
    |--------------------------------------------------------------
    | Pengelolaan bahan oleh admin
    |--------------------------------------------------------------
    */

    public function test_pengguna_biasa_tidak_dapat_mengelola_bahan(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/bahan/dokkai')
            ->assertForbidden();
    }

    public function test_tipe_bahan_asing_tidak_dikenali(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/bahan/entah')
            ->assertNotFound();
    }

    public function test_admin_dapat_menambah_bahan_dokkai(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.bahan.store', 'dokkai'), [
                'title' => 'Surat dari Teman',
                'level' => 'n5',
                'body' => 'Isi suratnya ditulis di sini.',
                'sort_order' => 0,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('comprehension_items', [
            'type' => 'dokkai',
            'title' => 'Surat dari Teman',
            'is_published' => false,
        ]);
    }

    public function test_dokkai_wajib_punya_teks(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.bahan.store', 'dokkai'), [
                'title' => 'Tanpa teks',
                'level' => 'n5',
                'sort_order' => 0,
            ])
            ->assertSessionHasErrors('body');
    }

    public function test_admin_dapat_mengunggah_rekaman_choukai(): void
    {
        Storage::fake(ComprehensionItem::DISK);

        $this->actingAs($this->admin())
            ->post(route('admin.bahan.store', 'choukai'), [
                'title' => 'Di Dalam Bus',
                'level' => 'n5',
                'audio' => UploadedFile::fake()
                    ->create('bus.mp3', 200, 'audio/mpeg'),
                'sort_order' => 0,
            ])
            ->assertRedirect();

        $item = ComprehensionItem::firstWhere('title', 'Di Dalam Bus');

        $this->assertNotNull($item);

        Storage::disk(ComprehensionItem::DISK)->assertExists($item->audio_path);
    }

    public function test_admin_dapat_menambah_soal_dengan_dua_pilihan(): void
    {
        $item = $this->bahan('dokkai', jumlahSoal: 0);

        $this->actingAs($this->admin())
            ->post(route('admin.bahan.soal.store', ['dokkai', $item]), [
                'question' => 'Kapan acaranya dimulai?',
                // Dua kolom terakhir dibiarkan kosong
                'pilihan' => [0 => 'Pagi', 1 => 'Malam', 2 => '', 3 => ''],
                'answer_index' => 1,
            ])
            ->assertRedirect();

        $soal = $item->questions()->firstOrFail();

        $this->assertSame(['Pagi', 'Malam'], $soal->options);
        $this->assertSame('Malam', $soal->jawaban());
    }

    public function test_kunci_pada_kolom_kosong_ditolak(): void
    {
        $item = $this->bahan('dokkai', jumlahSoal: 0);

        $this->actingAs($this->admin())
            ->post(route('admin.bahan.soal.store', ['dokkai', $item]), [
                'question' => 'Kapan acaranya dimulai?',
                'pilihan' => [0 => 'Pagi', 1 => 'Malam', 2 => '', 3 => ''],

                // Menunjuk kolom ketiga yang masih kosong
                'answer_index' => 2,
            ])
            // Galat formulir soal disimpan di kantongnya sendiri
            ->assertSessionHasErrors('answer_index', null, 'soal');

        $this->assertSame(0, $item->questions()->count());
    }

    public function test_bahan_belum_lengkap_tidak_dapat_ditayangkan(): void
    {
        $item = $this->bahan('dokkai', jumlahSoal: 0);
        $item->update(['is_published' => false]);

        $this->actingAs($this->admin())
            ->patch(route('admin.bahan.toggle', ['dokkai', $item]))
            ->assertSessionHasErrors('tayang');

        $this->assertFalse($item->fresh()->is_published);
    }

    public function test_bahan_lengkap_dapat_ditayangkan(): void
    {
        $item = $this->bahan('dokkai');
        $item->update(['is_published' => false]);

        $this->actingAs($this->admin())
            ->patch(route('admin.bahan.toggle', ['dokkai', $item]))
            ->assertRedirect();

        $this->assertTrue($item->fresh()->is_published);
    }

    public function test_menghapus_bahan_ikut_menghapus_soalnya(): void
    {
        $item = $this->bahan('dokkai');

        $this->actingAs($this->admin())
            ->delete(route('admin.bahan.destroy', ['dokkai', $item]))
            ->assertRedirect();

        $this->assertDatabaseCount('comprehension_items', 0);
        $this->assertDatabaseCount('comprehension_questions', 0);
    }

    public function test_bahan_tidak_dapat_dibuka_lewat_tipe_yang_salah(): void
    {
        $item = $this->bahan('dokkai');

        $this->actingAs($this->admin())
            ->get(route('admin.bahan.edit', ['choukai', $item]))
            ->assertNotFound();
    }
}
