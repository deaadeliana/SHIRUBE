<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Book;
use App\Models\Course;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $course = Course::where(
            'slug',
            'minna-no-nihongo'
        )->firstOrFail();

        $books = [
            [
                'volume' => 1,
                'title' => 'Minna no Nihongo I',
                'slug' => 'buku-1',
                'description' => 'Pembelajaran dasar Bab 1–25.',
                'sort_order' => 1,
                'is_available' => true,
            ],
            [
                'volume' => 2,
                'title' => 'Minna no Nihongo II',
                'slug' => 'buku-2',
                'description' => 'Pembelajaran lanjutan Bab 26–50.',
                'sort_order' => 2,
                'is_available' => true,
            ],
        ];

        foreach ($books as $book) {
            Book::updateOrCreate(
                [
                    'course_id' => $course->id,
                    'volume' => $book['volume'],
                ],
                [
                    'title' => $book['title'],
                    'slug' => $book['slug'],
                    'description' => $book['description'],
                    'sort_order' => $book['sort_order'],
                    'is_available' => $book['is_available'],
                ]
            );
        }
    }
}
