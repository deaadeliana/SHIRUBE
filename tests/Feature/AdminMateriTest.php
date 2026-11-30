<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\User;
use App\Models\Vocabulary;
use Database\Seeders\BookSeeder;
use Database\Seeders\ChapterContentSeeder;
use Database\Seeders\ChapterSeeder;
use Database\Seeders\CourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMateriTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            CourseSeeder::class,
            BookSeeder::class,
            ChapterSeeder::class,
            ChapterContentSeeder::class,
        ]);

        // is_admin sengaja tidak fillable, jadi diisi langsung
        $this->admin = User::factory()->create();
        $this->admin->is_admin = true;
        $this->admin->save();
    }

    private function lessonBab(int $nomor, string $type): Lesson
    {
        return Chapter::where('chapter_number', $nomor)
            ->firstOrFail()
            ->lessons()
            ->where('type', $type)
            ->firstOrFail();
    }

    /**
     * Seluruh bab hasil seeder kini sudah berisi materi dan
     * terbuka, jadi bab kosong dibuat sendiri di sini.
     */
    private function babKosong(): Chapter
    {
        return Chapter::create([
            'book_id' => Book::where('volume', 2)->firstOrFail()->id,
            'chapter_number' => 99,
            'title' => 'Bab Uji Coba',
            'slug' => 'bab-99',
            'description' => 'Bab tanpa materi untuk pengujian.',
            'sort_order' => 99,
            'is_available' => false,
        ]);
    }

    public function test_pengunjung_biasa_tidak_dapat_membuka_panel_admin(): void
    {
        // Pengunjung yang belum masuk diarahkan ke formulir masuk
        $this->get('/admin/materi')->assertRedirect('/masuk');

        $biasa = User::factory()->create();

        $this->actingAs($biasa)
            ->get('/admin/materi')
            ->assertForbidden();
    }

    public function test_panel_admin_terpisah_dari_situs_pembelajar(): void
    {
        $halaman = $this->actingAs($this->admin)->get('/admin');

        $halaman->assertOk()
            // Kerangka khusus panel administrator
            ->assertSee('PANEL ADMIN')
            ->assertSee('Lihat Situs')
            // Navigasi situs pembelajar tidak ikut terbawa
            ->assertDontSee('href="' . route('kuis') . '"', false)
            ->assertDontSee('href="' . route('progres') . '"', false)
            ->assertDontSee('href="' . route('kanji') . '"', false);
    }

    public function test_admin_melihat_daftar_jalur(): void
    {
        // Halaman materi kini bertingkat: jalur dulu, baru bukunya
        $this->actingAs($this->admin)
            ->get('/admin/materi')
            ->assertOk()
            ->assertSee('Jalur Pembelajaran')
            ->assertSee('Minna no Nihongo')
            ->assertSee('JLPT N5');
    }

    public function test_admin_melihat_buku_di_dalam_satu_jalur(): void
    {
        $course = Course::where('slug', 'minna-no-nihongo')->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('admin.materials.courses.show', $course))
            ->assertOk()
            ->assertSee('Minna no Nihongo I')
            ->assertSee('Minna no Nihongo II');
    }

    public function test_admin_melihat_bab_di_dalam_satu_buku(): void
    {
        $book = Book::where('volume', 1)->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('admin.materials.books.show', $book))
            ->assertOk()
            ->assertSee('Daftar Bab')
            ->assertSee('Bab 1');
    }

    public function test_admin_dapat_membuka_detail_bab_mana_pun(): void
    {
        // Bab tanpa materi tetap dapat dibuka dan dikelola
        $chapter = $this->babKosong();

        $this->actingAs($this->admin)
            ->get(route('admin.materials.show', $chapter))
            ->assertOk()
            ->assertSee('Buat Materi Kosakata');
    }

    public function test_admin_dapat_membuat_materi_baru_pada_bab_kosong(): void
    {
        $chapter = $this->babKosong();

        $this->actingAs($this->admin)
            ->post(
                route('admin.materials.lessons.store', $chapter),
                ['type' => 'vocabulary']
            )
            ->assertRedirect(route('admin.materials.show', $chapter));

        $this->assertDatabaseHas('lessons', [
            'chapter_id' => $chapter->id,
            'type' => 'vocabulary',
        ]);
    }

    public function test_admin_dapat_membuka_dan_menutup_bab(): void
    {
        $chapter = $this->babKosong();

        $this->assertFalse($chapter->is_available);

        $this->actingAs($this->admin)
            ->patch(route('admin.materials.status', $chapter))
            ->assertRedirect();

        $this->assertTrue($chapter->fresh()->is_available);
    }

    public function test_admin_dapat_menambah_kosakata_di_bab_selain_bab_1(): void
    {
        $lesson = $this->lessonBab(3, 'vocabulary');

        $this->actingAs($this->admin)
            ->post(route('admin.lessons.vocabularies.store', $lesson), [
                'japanese' => 'としょかん',
                'reading' => 'としょかん',
                'romaji' => 'toshokan',
                'meaning' => 'Perpustakaan',
                'sort_order' => 99,
            ])
            ->assertRedirect(
                route('admin.lessons.vocabularies.index', $lesson)
            );

        $this->assertDatabaseHas('vocabularies', [
            'lesson_id' => $lesson->id,
            'romaji' => 'toshokan',
        ]);
    }

    public function test_kosakata_bab_lain_tidak_dapat_diedit_lewat_materi_yang_salah(): void
    {
        $lessonBab2 = $this->lessonBab(2, 'vocabulary');

        $kataBab3 = Vocabulary::where(
            'lesson_id',
            $this->lessonBab(3, 'vocabulary')->id
        )->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route(
                'admin.lessons.vocabularies.edit',
                [$lessonBab2, $kataBab3]
            ))
            ->assertNotFound();
    }

    public function test_materi_kosakata_tidak_dapat_dibuka_sebagai_tata_bahasa(): void
    {
        $lesson = $this->lessonBab(1, 'vocabulary');

        $this->actingAs($this->admin)
            ->get(route('admin.lessons.grammar-points.index', $lesson))
            ->assertNotFound();
    }

    public function test_admin_dapat_menambah_soal_pilihan_ganda(): void
    {
        $lesson = $this->lessonBab(2, 'practice');

        $this->actingAs($this->admin)
            ->post(route('admin.lessons.exercises.store', $lesson), [
                'type' => Exercise::TYPE_MULTIPLE_CHOICE,
                'question' => 'Kata tunjuk untuk benda yang jauh?',
                'options' => ['これ', '', 'あれ', ''],
                'answer_index' => 2,
                'sort_order' => 99,
            ])
            ->assertRedirect(
                route('admin.lessons.exercises.index', $lesson)
            );

        $soal = Exercise::where('lesson_id', $lesson->id)
            ->where('sort_order', 99)
            ->firstOrFail();

        // Pilihan kosong dibuang dan kunci jawaban ikut digeser
        $this->assertSame(['これ', 'あれ'], $soal->options);
        $this->assertSame(1, $soal->answer_index);
        $this->assertSame('あれ', $soal->correctAnswer());
    }

    public function test_soal_pilihan_ganda_wajib_punya_dua_pilihan(): void
    {
        $lesson = $this->lessonBab(2, 'practice');

        $this->actingAs($this->admin)
            ->post(route('admin.lessons.exercises.store', $lesson), [
                'type' => Exercise::TYPE_MULTIPLE_CHOICE,
                'question' => 'Soal tanpa pilihan yang cukup',
                'options' => ['これ', '', '', ''],
                'answer_index' => 0,
                'sort_order' => 98,
            ])
            ->assertSessionHasErrors('options');
    }

    public function test_kunci_jawaban_harus_menunjuk_pilihan_yang_terisi(): void
    {
        $lesson = $this->lessonBab(2, 'practice');

        $this->actingAs($this->admin)
            ->post(route('admin.lessons.exercises.store', $lesson), [
                'type' => Exercise::TYPE_MULTIPLE_CHOICE,
                'question' => 'Kunci menunjuk pilihan kosong',
                'options' => ['これ', 'それ', '', ''],
                'answer_index' => 3,
                'sort_order' => 97,
            ])
            ->assertSessionHasErrors('answer_index');
    }
}
