<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Chapter;
use App\Models\Course;
use Illuminate\Database\Seeder;

class ChapterSeeder extends Seeder
{
    /**
     * Judul dan pokok bahasan tiap bab Minna no Nihongo.
     *
     * Buku I memuat Bab 1-25, Buku II memuat Bab 26-50.
     */
    private const DAFTAR_BAB = [
        // ----- Buku I -----
        1 => ['Perkenalan Diri', 'Pola です, じゃありません, dan partikel か untuk memperkenalkan diri.'],
        2 => ['Kata Tunjuk Benda', 'これ, それ, あれ serta この, その, あの untuk menunjuk benda.'],
        3 => ['Kata Tunjuk Tempat', 'ここ, そこ, あそこ, letak ruangan, dan cara menanyakan harga.'],
        4 => ['Waktu dan Jam', 'Membaca jam, hari, serta bentuk ます pada kata kerja.'],
        5 => ['Pergi dan Pulang', 'Kata kerja 行きます, 来ます, 帰ります beserta partikel へ dan で.'],
        6 => ['Kegiatan Sehari-hari', 'Partikel を, ajakan ませんか, dan ましょう.'],
        7 => ['Alat dan Pemberian', 'Partikel で sebagai alat, memberi dan menerima benda.'],
        8 => ['Kata Sifat', 'Kata sifat い dan な untuk menjelaskan sifat benda.'],
        9 => ['Suka dan Alasan', 'すきです, わかります, serta alasan dengan から dan どうして.'],
        10 => ['Keberadaan Benda', 'います dan あります untuk menyatakan keberadaan.'],
        11 => ['Kata Bantu Bilangan', 'Cara menghitung orang, benda, dan lama waktu.'],
        12 => ['Bentuk Lampau dan Perbandingan', 'Bentuk lampau kata sifat serta pola perbandingan.'],
        13 => ['Keinginan', 'がほしいです, たいです, dan tujuan pergi dengan に.'],
        14 => ['Bentuk て', 'Perubahan ke bentuk て, てください, dan ています.'],
        15 => ['Izin dan Larangan', 'てもいいです dan てはいけません.'],
        16 => ['Menggabungkan Kalimat', 'Bentuk て untuk merangkai urutan kegiatan.'],
        17 => ['Bentuk ない', 'ないでください dan なければなりません.'],
        18 => ['Bentuk Kamus', 'ことができます serta pola まえに.'],
        19 => ['Bentuk た', 'たことがあります dan たり…たりします.'],
        20 => ['Bentuk Biasa', 'Ragam santai yang dipakai dalam percakapan akrab.'],
        21 => ['Pendapat dan Kutipan', 'とおもいます dan といいます.'],
        22 => ['Klausa Penjelas', 'Anak kalimat yang menerangkan kata benda.'],
        23 => ['Waktu dan Syarat', 'Pola とき dan と untuk kejadian yang pasti.'],
        24 => ['Memberi dan Menerima Jasa', 'てあげます, てもらいます, dan てくれます.'],
        25 => ['Pengandaian', 'Pola たら dan ても.'],

        // ----- Buku II -----
        26 => ['Penjelasan dan Permintaan', 'んです serta ていただけませんか.'],
        27 => ['Bentuk Potensial', 'Menyatakan kemampuan, みえます, きこえます, dan しか.'],
        28 => ['Dua Kegiatan Sekaligus', 'ながら, kebiasaan dengan ています, dan penghubung し.'],
        29 => ['Keadaan dan Penyesalan', 'ています untuk keadaan serta てしまいました.'],
        30 => ['Persiapan', 'てあります dan ておきます.'],
        31 => ['Rencana', 'Bentuk kehendak, つもりです, dan よていです.'],
        32 => ['Saran dan Kemungkinan', 'ほうがいいです, でしょう, dan かもしれません.'],
        33 => ['Perintah dan Larangan', 'Bentuk perintah serta makna tulisan dan rambu.'],
        34 => ['Mengikuti Cara', 'とおりに, あとで, dan ないで.'],
        35 => ['Pengandaian ば', 'Pola ば dan なら.'],
        36 => ['Usaha dan Perubahan', 'ように dan ようになります.'],
        37 => ['Bentuk Pasif', 'Kalimat pasif dan cara pemakaiannya.'],
        38 => ['Menominalkan Kalimat', 'のは, のが, dan のを.'],
        39 => ['Menyatakan Sebab', 'Bentuk て sebagai sebab dan pola ので.'],
        40 => ['Keraguan dan Percobaan', 'かどうか serta てみます.'],
        41 => ['Memberi dan Menerima Sopan', 'いただきます, くださいます, dan やります.'],
        42 => ['Tujuan dan Kegunaan', 'ために dan のに.'],
        43 => ['Tampaknya', 'そうです untuk dugaan serta てきます.'],
        44 => ['Berlebihan dan Kemudahan', 'すぎます, やすい, dan にくい.'],
        45 => ['Keadaan Tertentu', 'ばあいは dan のに.'],
        46 => ['Waktu Kejadian', 'ところ, ばかり, dan はずです.'],
        47 => ['Mendengar Kabar', 'そうです untuk kabar dan ようです.'],
        48 => ['Bentuk Kausatif', 'Menyuruh dan mengizinkan orang lain.'],
        49 => ['Bahasa Hormat', 'Sonkeigo untuk menghormati lawan bicara.'],
        50 => ['Bahasa Merendah', 'Kenjougo untuk merendahkan diri sendiri.'],
    ];

    /**
     * Bab yang belum berisi materi sehingga tetap ditutup
     * untuk pengunjung. Buku I dan Buku II kini lengkap,
     * jadi daftarnya kosong.
     */
    private const BAB_TERTUTUP = [];

    public function run(): void
    {
        $course = Course::where('slug', 'minna-no-nihongo')
            ->firstOrFail();

        // Pembagian nomor bab untuk tiap buku
        $daftarBuku = [
            1 => ['awal' => 1, 'akhir' => 25],
            2 => ['awal' => 26, 'akhir' => 50],
        ];

        foreach ($daftarBuku as $volume => $rentang) {

            $book = Book::where('course_id', $course->id)
                ->where('volume', $volume)
                ->firstOrFail();

            for (
                $nomor = $rentang['awal'];
                $nomor <= $rentang['akhir'];
                $nomor++
            ) {

                [$judul, $deskripsi] = self::DAFTAR_BAB[$nomor];

                Chapter::updateOrCreate(
                    [
                        'book_id' => $book->id,
                        'chapter_number' => $nomor,
                    ],
                    [
                        'title' => $judul,
                        'slug' => 'bab-' . $nomor,
                        'description' => $deskripsi,
                        'sort_order' => $nomor,
                        'is_available' => ! in_array(
                            $nomor,
                            self::BAB_TERTUTUP,
                            true
                        ),
                    ]
                );
            }
        }
    }
}
