<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Mengisi database SHIRUBE secara berurutan.
     *
     * Semua seeder di bawah aman dijalankan berulang kali
     * karena memakai updateOrCreate.
     */
    public function run(): void
    {
        $this->call([
            CourseSeeder::class,
            BookSeeder::class,
            ChapterSeeder::class,
            ChapterContentSeeder::class,
            KanjiSeeder::class,
            KanaSeeder::class,
        ]);
    }
}
