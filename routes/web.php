<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AlurController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KanaController;
use App\Http\Controllers\KanjiController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\Admin\BookController as AdminBookController;
use App\Http\Controllers\Admin\ChapterController as AdminChapterController;
use App\Http\Controllers\Admin\ComprehensionController;
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\ExerciseController;
use App\Http\Controllers\Admin\GrammarPointController;
use App\Http\Controllers\Admin\JlptQuestionController;
use App\Http\Controllers\Admin\KanjiController as AdminKanjiController;
use App\Http\Controllers\Admin\LibraryController as AdminLibraryController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\TulisController;
use App\Http\Controllers\Admin\MaterialController;
use App\Http\Controllers\Admin\VocabularyController;

/*
|--------------------------------------------------------------------------
| Halaman Pengunjung
|--------------------------------------------------------------------------
*/

// Beranda
Route::get('/', [HomeController::class, 'index'])->name('beranda');

// Alur belajar berurutan untuk pemula
Route::get('/alur', [AlurController::class, 'index'])
    ->name('alur');

// Daftar jalur pembelajaran
Route::get('/materi', [CourseController::class, 'index'])
    ->name('materi');

// Tautan lama agar tetap dapat dibuka
Route::redirect('/materi/n5', '/materi/jlpt-n5');

// Satu jalur pembelajaran, misalnya Minna no Nihongo atau JLPT N5
Route::get('/materi/{course}', [CourseController::class, 'show'])
    ->name('materi.course');

// Daftar bab dalam satu buku
Route::get('/materi/{course}/{book}', [BookController::class, 'show'])
    ->scopeBindings()
    ->name('materi.book');

// Materi satu bab
Route::get(
    '/materi/{course}/{book}/{chapter}',
    [ChapterController::class, 'show']
)
    ->scopeBindings()
    ->name('materi.chapter');

// Pemeriksaan jawaban latihan
Route::post(
    '/materi/{course}/{book}/{chapter}/latihan',
    [PracticeController::class, 'check']
)
    ->scopeBindings()
    ->name('materi.chapter.practice');

/*
|--------------------------------------------------------------------------
| Kana: hiragana dan katakana
|--------------------------------------------------------------------------
*/

Route::get('/kana', [KanaController::class, 'index'])
    ->name('kana');

Route::get('/kana/belajar', [KanaController::class, 'study'])
    ->name('kana.belajar');

// Permainan mencocokkan kartu
Route::get('/game', [GameController::class, 'index'])
    ->name('game');

// Latihan menulis: urutan coretan kana dan kanji
Route::get('/tulis', [TulisController::class, 'index'])
    ->name('tulis');

/*
|--------------------------------------------------------------------------
| Kanji
|--------------------------------------------------------------------------
*/

Route::get('/kanji', [KanjiController::class, 'index'])
    ->name('kanji');

Route::get('/kanji/belajar', [KanjiController::class, 'study'])
    ->name('kanji.belajar');

/*
|--------------------------------------------------------------------------
| Perpustakaan
|--------------------------------------------------------------------------
*/

Route::get('/pustaka', [LibraryController::class, 'index'])
    ->name('pustaka');

// Berkas disimpan di luar folder publik, jadi dialirkan
// lewat controller supaya aksesnya terkendali.
Route::get('/pustaka/{book}/baca', [LibraryController::class, 'read'])
    ->name('pustaka.baca');

Route::get('/pustaka/{book}/sampul', [LibraryController::class, 'cover'])
    ->name('pustaka.sampul');

/*
|--------------------------------------------------------------------------
| Kuis
|--------------------------------------------------------------------------
*/

Route::get('/kuis', [QuizController::class, 'index'])
    ->name('kuis');

Route::post('/kuis/mulai', [QuizController::class, 'start'])
    ->name('kuis.mulai');

Route::get('/kuis/main', [QuizController::class, 'play'])
    ->name('kuis.main');

Route::post('/kuis/selesai', [QuizController::class, 'submit'])
    ->name('kuis.selesai');

Route::get('/kuis/hasil', [QuizController::class, 'result'])
    ->name('kuis.hasil');

// Rekaman untuk soal choukai
Route::get('/kuis/audio/{item}', [QuizController::class, 'audio'])
    ->name('kuis.audio');

/*
|--------------------------------------------------------------------------
| Akun Pembelajar
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/daftar', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/daftar', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.submit');

    // Diberi nama "login" karena ke sinilah middleware auth
    // mengarahkan pengunjung yang belum masuk.
    Route::get('/masuk', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/masuk', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.submit');

    // Pemulihan kata sandi lewat email
    Route::get('/lupa-sandi', [PasswordResetController::class, 'showRequest'])
        ->name('sandi.minta');

    Route::post('/lupa-sandi', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:5,1')
        ->name('sandi.kirim');

    Route::get('/atur-sandi/{token}', [PasswordResetController::class, 'showReset'])
        ->name('sandi.reset');

    Route::post('/atur-sandi', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:5,1')
        ->name('sandi.simpan');
});

Route::post('/keluar', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {

    // Progres belajar milik pengguna yang sedang masuk
    Route::get('/progres', [ProgressController::class, 'index'])
        ->name('progres');

    // Profil akun
    Route::get('/profil', [ProfileController::class, 'edit'])
        ->name('profil');

    Route::patch('/profil', [ProfileController::class, 'update'])
        ->name('profil.update');

    Route::put('/profil/kata-sandi', [ProfileController::class, 'updatePassword'])
        ->name('profil.password');

    // Lapor kesalahan materi atau soal
    Route::get('/laporan', [ReportController::class, 'index'])
        ->name('laporan');

    Route::post('/laporan', [ReportController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('laporan.store');

    // Testimoni ditulis dan diubah dari halaman profil
    Route::post('/profil/testimoni', [TestimonialController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('testimoni.store');
});

// Tautan lama agar tetap dapat dibuka
Route::redirect('/testimoni', '/profil');

/*
|--------------------------------------------------------------------------
| Administrator SHIRUBE
|--------------------------------------------------------------------------
*/

// Administrator memakai formulir masuk yang sama dengan
// pembelajar, hanya perannya yang dipilih berbeda.
Route::redirect('/admin/login', '/masuk?peran=admin');

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::view('/', 'admin.dashboard')->name('dashboard');

        /*
         | Materi disusun berlapis: jalur → buku → bab → materi.
         |
         | Bab dan buku diikat lewat id, bukan slug, karena
         | slugnya hanya unik di dalam induknya masing-masing.
         */

        // Daftar jalur pembelajaran
        Route::get('materi', [MaterialController::class, 'index'])
            ->name('materials.index');

        // --- Jalur ---
        Route::get('materi/jalur/buat', [AdminCourseController::class, 'create'])
            ->name('materials.courses.create');

        Route::post('materi/jalur', [AdminCourseController::class, 'store'])
            ->name('materials.courses.store');

        Route::get('materi/jalur/{course}', [AdminCourseController::class, 'show'])
            ->name('materials.courses.show');

        Route::get('materi/jalur/{course}/ubah', [AdminCourseController::class, 'edit'])
            ->name('materials.courses.edit');

        Route::put('materi/jalur/{course}', [AdminCourseController::class, 'update'])
            ->name('materials.courses.update');

        Route::delete('materi/jalur/{course}', [AdminCourseController::class, 'destroy'])
            ->name('materials.courses.destroy');

        // --- Buku ---
        Route::get(
            'materi/jalur/{course}/buku/buat',
            [AdminBookController::class, 'create']
        )->name('materials.books.create');

        Route::post(
            'materi/jalur/{course}/buku',
            [AdminBookController::class, 'store']
        )->name('materials.books.store');

        Route::get('materi/buku/{book:id}', [AdminBookController::class, 'show'])
            ->name('materials.books.show');

        Route::get('materi/buku/{book:id}/ubah', [AdminBookController::class, 'edit'])
            ->name('materials.books.edit');

        Route::put('materi/buku/{book:id}', [AdminBookController::class, 'update'])
            ->name('materials.books.update');

        Route::delete('materi/buku/{book:id}', [AdminBookController::class, 'destroy'])
            ->name('materials.books.destroy');

        // --- Bab ---
        Route::get(
            'materi/buku/{book:id}/bab/buat',
            [AdminChapterController::class, 'create']
        )->name('materials.chapters.create');

        Route::post(
            'materi/buku/{book:id}/bab',
            [AdminChapterController::class, 'store']
        )->name('materials.chapters.store');

        Route::get(
            'materi/bab/{chapter:id}',
            [MaterialController::class, 'show']
        )->name('materials.show');

        Route::get(
            'materi/bab/{chapter:id}/ubah',
            [AdminChapterController::class, 'edit']
        )->name('materials.chapters.edit');

        Route::put(
            'materi/bab/{chapter:id}',
            [AdminChapterController::class, 'update']
        )->name('materials.chapters.update');

        Route::delete(
            'materi/bab/{chapter:id}',
            [AdminChapterController::class, 'destroy']
        )->name('materials.chapters.destroy');

        // Membuka atau menutup bab untuk pengunjung
        Route::patch(
            'materi/bab/{chapter:id}/status',
            [MaterialController::class, 'toggleStatus']
        )->name('materials.status');

        // --- Materi di dalam bab ---
        Route::post(
            'materi/bab/{chapter:id}/materi',
            [MaterialController::class, 'storeLesson']
        )->name('materials.lessons.store');

        Route::put(
            'materi/pelajaran/{lesson}/ubah',
            [MaterialController::class, 'updateLesson']
        )->name('materials.lessons.update');

        Route::delete(
            'materi/pelajaran/{lesson}/hapus',
            [MaterialController::class, 'destroyLesson']
        )->name('materials.lessons.destroy');

        // CRUD kanji
        Route::resource('kanji', AdminKanjiController::class)
            ->except(['show']);

        // Perpustakaan: unggah buku dan rekaman choukai
        Route::patch('pustaka/{book}/tayang', [AdminLibraryController::class, 'toggle'])
            ->name('pustaka.toggle');

        Route::resource('pustaka', AdminLibraryController::class)
            ->parameters(['pustaka' => 'book'])
            ->except(['show']);

        /*
         | Bahan dokkai dan choukai. {tipe} menentukan yang mana,
         | jadi keduanya dikelola dengan satu controller.
         */
        Route::prefix('bahan/{tipe}')
            ->name('bahan.')
            ->group(function () {

                Route::get('/', [ComprehensionController::class, 'index'])
                    ->name('index');

                Route::get('buat', [ComprehensionController::class, 'create'])
                    ->name('create');

                Route::post('/', [ComprehensionController::class, 'store'])
                    ->name('store');

                Route::get('{item}/ubah', [ComprehensionController::class, 'edit'])
                    ->name('edit');

                Route::put('{item}', [ComprehensionController::class, 'update'])
                    ->name('update');

                Route::delete('{item}', [ComprehensionController::class, 'destroy'])
                    ->name('destroy');

                Route::patch('{item}/tayang', [ComprehensionController::class, 'toggle'])
                    ->name('toggle');

                Route::post(
                    '{item}/soal',
                    [ComprehensionController::class, 'storeQuestion']
                )->name('soal.store');

                Route::delete(
                    '{item}/soal/{question}',
                    [ComprehensionController::class, 'destroyQuestion']
                )->name('soal.destroy');
            });

        // Bank soal JLPT
        Route::get('bank', [JlptQuestionController::class, 'index'])
            ->name('bank.index');

        Route::get('bank/buat', [JlptQuestionController::class, 'create'])
            ->name('bank.create');

        Route::get('bank/impor', [JlptQuestionController::class, 'imporForm'])
            ->name('bank.impor.form');

        Route::post('bank/impor', [JlptQuestionController::class, 'impor'])
            ->name('bank.impor');

        Route::post('bank', [JlptQuestionController::class, 'store'])
            ->name('bank.store');

        Route::get('bank/{soal}/ubah', [JlptQuestionController::class, 'edit'])
            ->name('bank.edit');

        Route::put('bank/{soal}', [JlptQuestionController::class, 'update'])
            ->name('bank.update');

        Route::delete('bank/{soal}', [JlptQuestionController::class, 'destroy'])
            ->name('bank.destroy');

        Route::patch('bank/{soal}/tayang', [JlptQuestionController::class, 'toggle'])
            ->name('bank.toggle');

        // Pemantauan pengguna
        Route::get('pengguna', [AdminUserController::class, 'index'])
            ->name('pengguna.index');

        Route::get('pengguna/{user}', [AdminUserController::class, 'show'])
            ->name('pengguna.show');

        // Laporan dari pengguna
        Route::get('laporan', [AdminReportController::class, 'index'])
            ->name('laporan.index');

        Route::patch('laporan/{report}', [AdminReportController::class, 'update'])
            ->name('laporan.update');

        Route::delete('laporan/{report}', [AdminReportController::class, 'destroy'])
            ->name('laporan.destroy');

        // Testimoni
        Route::get('testimoni', [AdminTestimonialController::class, 'index'])
            ->name('testimoni.index');

        Route::patch(
            'testimoni/{testimonial}',
            [AdminTestimonialController::class, 'toggle']
        )->name('testimoni.toggle');

        Route::delete(
            'testimoni/{testimonial}',
            [AdminTestimonialController::class, 'destroy']
        )->name('testimoni.destroy');

        /*
         | Pengelolaan isi materi, selalu terikat pada satu
         | materi (lesson) sehingga berlaku untuk semua bab.
         */
        Route::prefix('materi/pelajaran/{lesson}')
            ->name('lessons.')
            ->scopeBindings()
            ->group(function () {

                Route::resource('kosakata', VocabularyController::class)
                    ->parameters(['kosakata' => 'vocabulary'])
                    ->names('vocabularies')
                    ->except(['show']);

                Route::resource('bunpou', GrammarPointController::class)
                    ->parameters(['bunpou' => 'grammarPoint'])
                    ->names('grammar-points')
                    ->except(['show']);

                Route::resource('latihan', ExerciseController::class)
                    ->parameters(['latihan' => 'exercise'])
                    ->names('exercises')
                    ->except(['show']);
            });
    });
