# SHIRUBE — Belajar Bahasa Jepang dari Nol

Situs belajar bahasa Jepang berbahasa Indonesia. Materinya
tersusun dari nol: hiragana, katakana, kanji, kosakata, dan tata
bahasa — lengkap dengan kuis, latihan menulis urutan coretan, dan
permainan untuk menghafal sambil bermain.

Dibangun dengan **Laravel 12** dan **PHP 8.2**, tanpa kerangka
JavaScript. Seluruh antarmuka ditulis sendiri dengan Blade dan CSS.

![Beranda SHIRUBE](docs/tangkapan/beranda.jpg)

---

## Apa yang bisa dilakukan

### Untuk pembelajar

| Halaman | Isinya |
|---|---|
| **Alur Belajar** | Enam langkah berurutan untuk pemula total. Kanji sengaja ditaruh di langkah keempat, bukan di awal |
| **Kana** | 208 huruf hiragana dan katakana, tersusun per baris, dengan kartu belajar bolak-balik |
| **Kanji** | 261 kanji JLPT N5–N4 per tema, beserta cara baca dan contoh kata |
| **Materi** | 50 bab Minna no Nihongo I & II: kosakata, pola kalimat, dan latihan tiap bab |
| **JLPT N5/N4** | Daftar periksa per bagian ujian, dengan tombol yang langsung memulai latihan |
| **Kuis** | Lima bagian JLPT — Moji, Goi, Bunpou, Dokkai, Choukai |
| **Latihan Menulis** | Urutan coretan 403 huruf, dianimasikan langkah demi langkah, dengan kanvas untuk menjiplak |
| **Game** | Tiga permainan: Cocokkan Kartu, Hujan Huruf, dan Tebak Gambar |
| **Pustaka** | Buku PDF/EPUB yang diunggah pengelola, dibaca langsung di peramban |
| **Progres** | Riwayat belajar, nilai tiap bab, dan rentetan hari berturut-turut |

### Untuk pengelola

Panel admin terpisah dari situs pembelajar, dengan CRUD penuh:

- **Materi** berlapis: jalur → buku → bab → kosakata, tata bahasa, dan soal
- **Kanji**, **Pustaka**, dan **Bahan Soal** (bacaan dan rekaman menyimak)
- **Bank Soal JLPT** beserta impor massal dari teks
- **Pemantauan pengguna**, laporan kekeliruan, dan tinjauan testimoni

---

## Tangkapan layar

| Kana | Latihan Menulis |
|---|---|
| ![Tabel kana](docs/tangkapan/kana.jpg) | ![Urutan coretan](docs/tangkapan/tulis.jpg) |

| Kuis | Game |
|---|---|
| ![Pengaturan kuis](docs/tangkapan/kuis.jpg) | ![Tebak Gambar](docs/tangkapan/game.jpg) |

---

## Menjalankan di komputer sendiri

Yang dibutuhkan: **PHP 8.2+**, **Composer**, **Node.js**, dan
**MySQL**.

```bash
git clone https://github.com/<nama-akun>/shirube.git
cd shirube

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Sunting `.env`, isikan nama basis data dan kata sandinya:

```
DB_DATABASE=shirube
DB_USERNAME=root
DB_PASSWORD=
```

Lalu siapkan isinya:

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`.

### Menyiapkan akun pengelola

Akun pertama didaftarkan lewat halaman **Daftar**, lalu ditandai
sebagai pengelola:

```bash
php artisan tinker --execute="App\Models\User::first()->update(['is_admin' => true]);"
```

Kata sandi pengelola dapat diganti kapan saja tanpa menampilkannya
di layar:

```bash
php artisan admin:password
```

### Data urutan coretan

Animasi urutan coretan memakai data [KanjiVG](https://kanjivg.tagaini.net).
Berkasnya sudah ikut di dalam repositori (`public/coretan`). Untuk
menyiapkannya ulang dari sumber aslinya:

```bash
php artisan coretan:impor /folder/hasil-ekstrak-kanjivg
```

---

## Pengujian

```bash
php artisan test
```

Saat ini **261 pengujian** mencakup antara lain: pemisahan akses
admin, penilaian kuis yang dihitung ulang di server, kunci jawaban
yang tidak ikut terkirim ke halaman, penghapusan berantai materi,
serta perhitungan rentetan hari.

---

## Catatan teknis

Beberapa keputusan yang mungkin menarik dibaca:

- **Penilaian kuis dihitung ulang di server** dari data sesi, bukan
  dari jawaban yang dikirim peramban.
- **Kunci jawaban tidak dikirim** ke halaman latihan bab, dan naskah
  rekaman choukai disaring sebelum soal ditampilkan.
- **Berkas unggahan disimpan di luar folder publik** lalu dialirkan
  lewat controller, sehingga buku yang belum ditayangkan tidak dapat
  dijangkau lewat tebakan URL.
- **Kolom kana memakai perbandingan biner**, karena collation bawaan
  MySQL menganggap か dan が kata yang sama sehingga separuh daftar
  kana saling menimpa.
- **`is_admin` sengaja tidak `fillable`**, supaya status pengelola
  tidak bisa disisipkan lewat formulir pendaftaran.

---

## Lisensi dan sumber

- Kode ditulis sendiri dan dirilis dengan lisensi MIT.
- Data urutan coretan berasal dari **KanjiVG** oleh Ulrich Apel,
  dipakai dengan lisensi
  [CC BY-SA 3.0](https://creativecommons.org/licenses/by-sa/3.0/).
- Penjelasan tata bahasa dan contoh kalimat ditulis ulang sendiri,
  bukan salinan dari buku mana pun. Judul buku disebut hanya sebagai
  acuan urutan materi.
- Berkas yang diunggah pengelola (isi pustaka dan rekaman) tidak
  ikut di dalam repositori ini.
