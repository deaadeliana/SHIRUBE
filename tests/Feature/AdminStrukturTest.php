<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use App\Models\Vocabulary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengelola dapat membangun struktur materi dari nol:
 * jalur, buku, bab, sampai materi di dalamnya.
 */
class AdminStrukturTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->admin->is_admin = true;
        $this->admin->save();

        $this->actingAs($this->admin);
    }

    private function jalur(array $ubah = []): Course
    {
        return Course::create(array_merge([
            'name' => 'JLPT N5',
            'slug' => 'jlpt-n5',
            'description' => 'Tingkat dasar.',
            'category' => 'book',
            'sort_order' => 1,
            'is_available' => true,
        ], $ubah));
    }

    private function buku(Course $course, array $ubah = []): Book
    {
        return $course->books()->create(array_merge([
            'volume' => 1,
            'title' => 'Bunpou — Tata Bahasa',
            'slug' => 'bunpou',
            'description' => 'Pola kalimat.',
            'sort_order' => 1,
            'is_available' => true,
        ], $ubah));
    }

    private function bab(Book $book, array $ubah = []): Chapter
    {
        return $book->chapters()->create(array_merge([
            'chapter_number' => 1,
            'title' => 'Perkenalan Diri',
            'slug' => 'bab-1',
            'description' => 'Menyebutkan nama dan asal.',
            'sort_order' => 1,
            'is_available' => false,
        ], $ubah));
    }

    /*
    |--------------------------------------------------------------
    | Jalur
    |--------------------------------------------------------------
    */

    public function test_admin_dapat_membuat_jalur_baru(): void
    {
        $this->post(route('admin.materials.courses.store'), [
            'name' => 'JLPT N3',
            'slug' => 'jlpt-n3',
            'description' => 'Tingkat menengah.',
            'category' => 'book',
            'sort_order' => 4,
            'is_available' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('courses', [
            'slug' => 'jlpt-n3',
            'is_available' => true,
        ]);
    }

    public function test_slug_jalur_tidak_boleh_kembar(): void
    {
        $this->jalur();

        $this->post(route('admin.materials.courses.store'), [
            'name' => 'Jalur lain dengan slug sama',
            'slug' => 'jlpt-n5',
            'category' => 'book',
            'sort_order' => 2,
        ])->assertSessionHasErrors('slug');

        $this->assertSame(1, Course::count());
    }

    public function test_slug_jalur_menolak_huruf_besar_dan_spasi(): void
    {
        $this->post(route('admin.materials.courses.store'), [
            'name' => 'Jalur Baru',
            'slug' => 'JLPT N3',
            'category' => 'book',
            'sort_order' => 2,
        ])->assertSessionHasErrors('slug');
    }

    public function test_admin_dapat_mengubah_jalur(): void
    {
        $course = $this->jalur();

        $this->put(route('admin.materials.courses.update', $course), [
            'name' => 'JLPT N5 (Dasar)',
            'slug' => 'jlpt-n5',
            'description' => 'Keterangan baru.',
            'category' => 'book',
            'sort_order' => 2,
            'is_available' => '0',
        ])->assertRedirect();

        $course->refresh();

        $this->assertSame('JLPT N5 (Dasar)', $course->name);
        $this->assertFalse($course->is_available);
    }

    /*
    |--------------------------------------------------------------
    | Buku
    |--------------------------------------------------------------
    */

    public function test_admin_dapat_menambah_buku_pada_jalur(): void
    {
        $course = $this->jalur();

        $this->post(route('admin.materials.books.store', $course), [
            'title' => 'Choukai — Menyimak',
            'slug' => 'choukai',
            'volume' => 5,
            'description' => 'Latihan menyimak.',
            'sort_order' => 5,
            'is_available' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('books', [
            'course_id' => $course->id,
            'slug' => 'choukai',
        ]);
    }

    public function test_slug_buku_boleh_sama_di_jalur_berbeda(): void
    {
        $n5 = $this->jalur();
        $n4 = $this->jalur(['slug' => 'jlpt-n4', 'name' => 'JLPT N4']);

        $this->buku($n5);

        $this->post(route('admin.materials.books.store', $n4), [
            'title' => 'Bunpou — Tata Bahasa',
            'slug' => 'bunpou',
            'volume' => 1,
            'sort_order' => 1,
            'is_available' => '1',
        ])->assertRedirect();

        $this->assertSame(2, Book::where('slug', 'bunpou')->count());
    }

    public function test_slug_buku_tidak_boleh_kembar_di_jalur_yang_sama(): void
    {
        $course = $this->jalur();

        $this->buku($course);

        $this->post(route('admin.materials.books.store', $course), [
            'title' => 'Buku lain',
            'slug' => 'bunpou',
            'volume' => 2,
            'sort_order' => 2,
        ])->assertSessionHasErrors('slug');
    }

    /*
    |--------------------------------------------------------------
    | Bab
    |--------------------------------------------------------------
    */

    public function test_admin_dapat_menambah_bab_pada_bagian_jlpt(): void
    {
        $book = $this->buku($this->jalur());

        $this->post(route('admin.materials.chapters.store', $book), [
            'chapter_number' => 1,
            'title' => 'Perkenalan Diri',
            'slug' => 'bab-1',
            'description' => 'Menyebutkan nama dan asal.',
            'sort_order' => 1,
            'is_available' => '0',
            'siapkan_materi' => '1',
        ])->assertRedirect();

        $chapter = Chapter::firstWhere('slug', 'bab-1');

        $this->assertNotNull($chapter);
        $this->assertSame($book->id, $chapter->book_id);

        // Ketiga wadah materi ikut disiapkan
        $this->assertSame(
            ['vocabulary', 'grammar', 'practice'],
            $chapter->lessons()->orderBy('sort_order')->pluck('type')->all()
        );
    }

    public function test_bab_dapat_dibuat_tanpa_wadah_materi(): void
    {
        $book = $this->buku($this->jalur());

        $this->post(route('admin.materials.chapters.store', $book), [
            'chapter_number' => 2,
            'title' => 'Bab tanpa wadah',
            'slug' => 'bab-2',
            'sort_order' => 2,
            'siapkan_materi' => '0',
        ])->assertRedirect();

        $this->assertSame(0, Lesson::count());
    }

    public function test_nomor_bab_tidak_boleh_kembar_dalam_satu_buku(): void
    {
        $book = $this->buku($this->jalur());

        $this->bab($book);

        $this->post(route('admin.materials.chapters.store', $book), [
            'chapter_number' => 1,
            'title' => 'Bab dengan nomor kembar',
            'slug' => 'bab-lain',
            'sort_order' => 1,
        ])->assertSessionHasErrors('chapter_number');
    }

    public function test_slug_bab_boleh_sama_di_buku_berbeda(): void
    {
        $course = $this->jalur();

        $bunpou = $this->buku($course);
        $choukai = $this->buku($course, [
            'volume' => 2,
            'slug' => 'choukai',
            'title' => 'Choukai — Menyimak',
        ]);

        $this->bab($bunpou);

        $this->post(route('admin.materials.chapters.store', $choukai), [
            'chapter_number' => 1,
            'title' => 'Bab 1 Choukai',
            'slug' => 'bab-1',
            'sort_order' => 1,
        ])->assertRedirect();

        $this->assertSame(2, Chapter::where('slug', 'bab-1')->count());
    }

    public function test_bab_dibuka_lewat_id_bukan_slug_yang_kembar(): void
    {
        $course = $this->jalur();

        $satu = $this->bab($this->buku($course));

        $dua = $this->bab(
            $this->buku($course, [
                'volume' => 2,
                'slug' => 'choukai',
                'title' => 'Choukai — Menyimak',
            ]),
            ['title' => 'Bab milik Choukai']
        );

        // Slugnya sama, jadi id yang menentukan bab mana yang dibuka
        $this->get(route('admin.materials.show', $dua->id))
            ->assertOk()
            ->assertSee('Bab milik Choukai')
            ->assertDontSee($satu->title);
    }

    public function test_admin_dapat_mengubah_bab(): void
    {
        $chapter = $this->bab($this->buku($this->jalur()));

        $this->put(route('admin.materials.chapters.update', $chapter->id), [
            'chapter_number' => 1,
            'title' => 'Judul Bab yang Diperbaiki',
            'slug' => 'bab-1',
            'description' => 'Keterangan baru.',
            'sort_order' => 1,
            'is_available' => '1',
        ])->assertRedirect();

        $chapter->refresh();

        $this->assertSame('Judul Bab yang Diperbaiki', $chapter->title);
        $this->assertTrue($chapter->is_available);
    }

    /*
    |--------------------------------------------------------------
    | Penghapusan berantai
    |--------------------------------------------------------------
    */

    public function test_menghapus_bab_ikut_membuang_materinya(): void
    {
        $book = $this->buku($this->jalur());
        $chapter = $this->bab($book);

        $lesson = Lesson::create([
            'course_id' => $book->course_id,
            'chapter_id' => $chapter->id,
            'title' => 'Kosakata Bab 1',
            'slug' => 'kosakata-bab-1',
            'type' => 'vocabulary',
            'sort_order' => 1,
            'is_published' => true,
        ]);

        Vocabulary::create([
            'lesson_id' => $lesson->id,
            'japanese' => 'がくせい',
            'reading' => 'がくせい',
            'romaji' => 'gakusei',
            'meaning' => 'Pelajar',
            'sort_order' => 1,
        ]);

        $this->delete(route('admin.materials.chapters.destroy', $chapter->id))
            ->assertRedirect();

        $this->assertDatabaseCount('chapters', 0);
        $this->assertDatabaseCount('lessons', 0);
        $this->assertDatabaseCount('vocabularies', 0);
    }

    public function test_menghapus_jalur_ikut_membuang_buku_dan_babnya(): void
    {
        $course = $this->jalur();
        $book = $this->buku($course);

        $this->bab($book);
        $this->bab($book, ['chapter_number' => 2, 'slug' => 'bab-2']);

        $this->delete(route('admin.materials.courses.destroy', $course))
            ->assertRedirect(route('admin.materials.index'));

        $this->assertDatabaseCount('courses', 0);
        $this->assertDatabaseCount('books', 0);
        $this->assertDatabaseCount('chapters', 0);
    }

    /*
    |--------------------------------------------------------------
    | Materi di dalam bab
    |--------------------------------------------------------------
    */

    public function test_admin_dapat_mengubah_judul_dan_status_materi(): void
    {
        $book = $this->buku($this->jalur());
        $chapter = $this->bab($book);

        $lesson = Lesson::create([
            'course_id' => $book->course_id,
            'chapter_id' => $chapter->id,
            'title' => 'Kosakata Bab 1',
            'slug' => 'kosakata-bab-1',
            'type' => 'vocabulary',
            'sort_order' => 1,
            'is_published' => true,
        ]);

        $this->put(route('admin.materials.lessons.update', $lesson), [
            'title' => 'Kosakata Perkenalan',
            'content' => 'Kata-kata yang dipakai saat berkenalan.',
            'sort_order' => 2,
            'is_published' => '0',
        ])->assertRedirect(route('admin.materials.show', $chapter->id));

        $lesson->refresh();

        $this->assertSame('Kosakata Perkenalan', $lesson->title);
        $this->assertFalse($lesson->is_published);
    }

    /*
    |--------------------------------------------------------------
    | Batas akses
    |--------------------------------------------------------------
    */

    public function test_pengguna_biasa_tidak_dapat_mengubah_struktur(): void
    {
        $course = $this->jalur();

        $this->actingAs(User::factory()->create());

        $this->get(route('admin.materials.courses.create'))->assertForbidden();
        $this->post(route('admin.materials.courses.store'), [])->assertForbidden();
        $this->delete(route('admin.materials.courses.destroy', $course))
            ->assertForbidden();

        $this->assertSame(1, Course::count());
    }
}
