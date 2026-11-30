<?php

namespace Tests\Feature;

use Database\Seeders\BookSeeder;
use Database\Seeders\ChapterContentSeeder;
use Database\Seeders\ChapterSeeder;
use Database\Seeders\CourseSeeder;
use Database\Seeders\KanjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_dapat_dibuka_meski_database_kosong(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Belajar Bahasa Jepang');
    }

    public function test_beranda_menampilkan_jumlah_isi_materi(): void
    {
        $this->seed([
            CourseSeeder::class,
            BookSeeder::class,
            ChapterSeeder::class,
            ChapterContentSeeder::class,
            KanjiSeeder::class,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Bab materi')
            ->assertSee('Kosakata')
            ->assertSee('Kanji')
            // 50 bab dan 261 kanji hasil seeder
            ->assertSee('50')
            ->assertSee('261');
    }

    public function test_beranda_mengajak_mendaftar_untuk_pengunjung(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Daftar Gratis');
    }
}
