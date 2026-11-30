<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $courses = [
            [
                'name' => 'Minna no Nihongo',
                'slug' => 'minna-no-nihongo',
                'description' => 'Belajar berdasarkan bab Minna no Nihongo I dan II.',
                'category' => 'book',
                'sort_order' => 1,
                'is_available' => true,
            ],
            [
                'name' => 'JLPT N5',
                'slug' => 'jlpt-n5',
                'description' => 'Pembelajaran bahasa Jepang tingkat dasar.',
                'category' => 'jlpt',
                'sort_order' => 2,
                'is_available' => true,
            ],
            [
                'name' => 'JLPT N4',
                'slug' => 'jlpt-n4',
                'description' => 'Pembelajaran tingkat dasar lanjutan.',
                'category' => 'jlpt',
                'sort_order' => 3,

                // Kanji, kosakata, dan pola N4 sudah ada isinya
                'is_available' => true,
            ],
            [
                'name' => 'JLPT N3',
                'slug' => 'jlpt-n3',
                'description' => 'Pembelajaran tingkat menengah.',
                'category' => 'jlpt',
                'sort_order' => 4,
                'is_available' => false,
            ],
            [
                'name' => 'JLPT N2',
                'slug' => 'jlpt-n2',
                'description' => 'Pembelajaran tingkat menengah atas.',
                'category' => 'jlpt',
                'sort_order' => 5,
                'is_available' => false,
            ],
            [
                'name' => 'JLPT N1',
                'slug' => 'jlpt-n1',
                'description' => 'Pembelajaran tingkat mahir.',
                'category' => 'jlpt',
                'sort_order' => 6,
                'is_available' => false,
            ],
        ];

        foreach ($courses as $course) {
            DB::table('courses')->updateOrInsert(
                ['slug' => $course['slug']],
                array_merge($course, [
                    'updated_at' => now(),
                ])
            );
        }
    }
}
