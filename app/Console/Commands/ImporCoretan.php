<?php

namespace App\Console\Commands;

use App\Models\Kana;
use App\Models\Kanji;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Mengambil urutan coretan dari berkas KanjiVG.
 *
 * Yang disimpan hanya jalur tiap coretan beserta letak nomornya,
 * bukan SVG mentahnya, supaya ringan dimuat dan mudah dianimasikan.
 *
 * Sumber data: KanjiVG (https://kanjivg.tagaini.net),
 * Ulrich Apel, lisensi Creative Commons BY-SA 3.0.
 */
class ImporCoretan extends Command
{
    protected $signature = 'coretan:impor
        {sumber : Folder hasil ekstrak KanjiVG, yang berisi berkas .svg}';

    protected $description = 'Menyiapkan data urutan coretan kana dan kanji';

    /**
     * Ukuran kanvas bawaan KanjiVG.
     */
    private const KANVAS = 109;

    public function handle(): int
    {
        $sumber = $this->argument('sumber');

        if (! File::isDirectory($sumber)) {
            $this->error('Folder sumber tidak ditemukan: ' . $sumber);

            return self::FAILURE;
        }

        $tujuan = public_path('coretan');

        File::ensureDirectoryExists($tujuan);

        $huruf = $this->daftarHuruf();

        $this->info('Memproses ' . $huruf->count() . ' huruf…');

        $bar = $this->output->createProgressBar($huruf->count());

        $berhasil = 0;
        $gagal = [];

        foreach ($huruf as $karakter) {

            $data = $this->baca($sumber, $karakter);

            if ($data === null) {
                $gagal[] = $karakter;
            } else {
                File::put(
                    $tujuan . '/' . $this->namaBerkas($karakter) . '.json',
                    json_encode($data, JSON_UNESCAPED_UNICODE)
                );

                $berhasil++;
            }

            $bar->advance();
        }

        $bar->finish();

        $this->newLine(2);
        $this->info($berhasil . ' huruf tersimpan di public/coretan.');

        if ($gagal !== []) {
            $this->warn(
                count($gagal) . ' huruf tidak ada datanya: '
                    . implode(' ', array_slice($gagal, 0, 30))
                    . (count($gagal) > 30 ? ' …' : '')
            );
        }

        return self::SUCCESS;
    }

    /**
     * Semua kana dan kanji yang ada di basis data.
     */
    private function daftarHuruf()
    {
        return Kana::pluck('character')
            ->merge(Kanji::pluck('character'))

            // Kana gabungan seperti きゃ terdiri dari dua huruf.
            // KanjiVG hanya punya data per huruf tunggal, dan
            // nama berkasnya memakai kode huruf pertama — kalau
            // ikut diproses, datanya akan menimpa berkas き.
            ->filter(fn (string $k) => mb_strlen($k, 'UTF-8') === 1)
            ->unique()
            ->values();
    }

    /**
     * Nama berkas KanjiVG memakai kode Unicode lima digit heksa.
     */
    private function namaBerkas(string $karakter): string
    {
        return sprintf('%05x', mb_ord($karakter, 'UTF-8'));
    }

    /**
     * Membaca satu berkas SVG lalu mengambil jalur tiap coretan
     * beserta koordinat nomornya.
     *
     * @return array{kanvas: int, coretan: array<int, string>,
     *     nomor: array<int, array{x: float, y: float}>}|null
     */
    private function baca(string $sumber, string $karakter): ?array
    {
        $berkas = $sumber . '/' . $this->namaBerkas($karakter) . '.svg';

        if (! File::exists($berkas)) {
            return null;
        }

        $isi = File::get($berkas);

        // Jalur tiap coretan, berurutan sesuai penulisannya
        preg_match_all(
            '/<path id="kvg:[^"]*-s\d+"[^>]*\bd="([^"]+)"/',
            $isi,
            $cocok
        );

        $coretan = $cocok[1] ?? [];

        if ($coretan === []) {
            return null;
        }

        // Letak angka urutan, dipakai menggambar penandanya
        preg_match_all(
            '/<text transform="matrix\([^)]*?([\d.-]+)\s+([\d.-]+)\)">/',
            $isi,
            $angka
        );

        $nomor = [];

        foreach ($angka[1] ?? [] as $i => $x) {
            $nomor[] = [
                'x' => (float) $x,
                'y' => (float) ($angka[2][$i] ?? 0),
            ];
        }

        return [
            'kanvas' => self::KANVAS,
            'coretan' => $coretan,
            'nomor' => $nomor,
        ];
    }
}
