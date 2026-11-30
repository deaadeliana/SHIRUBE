<?php

namespace Database\Seeders;

use App\Models\Kana;
use Illuminate\Database\Seeder;

class KanaSeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('seeders/data/kana.php');

        $urutan = 0;

        foreach ($data as $kelompok => $baris) {

            foreach ($baris as $namaBaris => $daftar) {

                foreach ($daftar as [$hiragana, $katakana, $romaji]) {

                    $urutan++;

                    foreach (
                        ['hiragana' => $hiragana, 'katakana' => $katakana]
                        as $script => $karakter
                    ) {
                        Kana::updateOrCreate(
                            [
                                'script' => $script,
                                'character' => $karakter,
                            ],
                            [
                                'romaji' => $romaji,
                                'kelompok' => $kelompok,
                                'baris' => $namaBaris,
                                'sort_order' => $urutan,
                            ]
                        );
                    }
                }
            }
        }
    }
}
