<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Exercise;
use Database\Seeders\BookSeeder;
use Database\Seeders\ChapterContentSeeder;
use Database\Seeders\ChapterSeeder;
use Database\Seeders\CourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LatihanTest extends TestCase
{
    use RefreshDatabase;

    private const URL_BAB_1 =
        '/materi/minna-no-nihongo/buku-1/bab-1';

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

    /**
     * Soal latihan Bab 1 beserta kunci jawabannya.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Exercise>
     */
    private function soalBab1()
    {
        $chapter = Chapter::where('chapter_number', 1)->firstOrFail();

        return $chapter->lessons()
            ->where('type', 'practice')
            ->firstOrFail()
            ->exercises()
            ->orderBy('sort_order')
            ->get();
    }

    public function test_semua_jawaban_benar_mendapat_nilai_seratus(): void
    {
        $jawaban = [];

        foreach ($this->soalBab1() as $soal) {
            $jawaban[$soal->id] = $soal->isMultipleChoice()
                ? (string) $soal->answer_index
                : $soal->answer_text;
        }

        $response = $this->post(
            self::URL_BAB_1 . '/latihan',
            ['jawaban' => $jawaban]
        );

        $response->assertRedirect();

        $hasil = session('hasilLatihan');

        $this->assertSame(100, $hasil['nilai']);
        $this->assertSame($hasil['total'], $hasil['benar']);
    }

    public function test_jawaban_kosong_mendapat_nilai_nol(): void
    {
        $this->post(self::URL_BAB_1 . '/latihan', [])
            ->assertRedirect();

        $hasil = session('hasilLatihan');

        $this->assertSame(0, $hasil['benar']);
        $this->assertSame(0, $hasil['nilai']);
    }

    public function test_jawaban_isian_mengabaikan_spasi_dan_tanda_titik(): void
    {
        $soal = $this->soalBab1()
            ->firstWhere('type', Exercise::TYPE_SHORT_ANSWER);

        $this->assertNotNull($soal);

        // Jawaban benar tetapi tanpa spasi dan tanpa tanda 。
        $this->assertTrue($soal->isCorrect('わたしはがくせいです'));

        // Jawaban yang memang salah tetap dinilai salah
        $this->assertFalse($soal->isCorrect('わたしは せんせいです。'));
    }

    public function test_hasil_latihan_muncul_di_halaman_bab(): void
    {
        $soal = $this->soalBab1()->first();

        $this->followingRedirects()
            ->post(self::URL_BAB_1 . '/latihan', [
                'jawaban' => [$soal->id => (string) $soal->answer_index],
            ])
            ->assertOk()
            ->assertSee('Nilai kamu')
            ->assertSee('Jawaban benar');
    }

    public function test_latihan_bab_yang_belum_dibuka_ditolak(): void
    {
        Chapter::where('chapter_number', 20)
            ->firstOrFail()
            ->update(['is_available' => false]);

        $this->post(
            '/materi/minna-no-nihongo/buku-1/bab-20/latihan',
            []
        )->assertNotFound();
    }
}
