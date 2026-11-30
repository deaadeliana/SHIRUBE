<?php

namespace Database\Seeders;

use App\Models\Kanji;
use Illuminate\Database\Seeder;

class KanjiSeeder extends Seeder
{
    /**
     * Berkas data kanji untuk tiap tingkat JLPT.
     */
    private const SUMBER = [
        'n5' => 'seeders/data/kanji-n5.php',
        'n4' => 'seeders/data/kanji-n4.php',
    ];

    public function run(): void
    {
        foreach (self::SUMBER as $level => $berkas) {

            $jalur = database_path($berkas);

            if (! file_exists($jalur)) {
                $this->command?->warn(
                    "Data kanji {$level} belum ada, dilewati."
                );

                continue;
            }

            $urutan = 0;

            // Berkasnya dikelompokkan per tema
            foreach (require $jalur as $kategori => $daftar) {
                foreach ($daftar as $baris) {

                    $urutan++;

                    Kanji::updateOrCreate(
                        ['character' => $baris[0]],
                        [
                            'onyomi' => $baris[1] ?: null,
                            'kunyomi' => $baris[2] ?: null,
                            'meaning' => $baris[3],
                            'level' => $level,
                            'category' => $kategori,
                            'example' => $baris[4] ?: null,
                            'example_reading' => $baris[5] ?: null,
                            'example_meaning' => $baris[6] ?: null,
                            'sort_order' => $urutan,
                        ]
                    );
                }
            }
        }
    }
}
