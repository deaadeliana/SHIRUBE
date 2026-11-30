# Catatan Pemasangan Online

Langkah memasang SHIRUBE di hosting. Urutannya penting pada
nomor 3 dan 4.

---

## 1. Yang dibutuhkan hosting

- PHP **8.2** atau lebih baru
- MySQL atau MariaDB
- Ekstensi PHP bawaan Laravel: `mbstring`, `pdo_mysql`, `openssl`,
  `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`
- Disk yang isinya **tidak terhapus tiap kali deploy**, karena
  unggahan pengelola disimpan di `storage/app/private`

Hosting yang disknya direset tiap deploy (banyak layanan gratis
berbasis kontainer) akan menghapus buku pustaka dan rekaman
choukai setiap kali kode diperbarui.

---

## 2. Menyiapkan berkas

```bash
composer install --no-dev --optimize-autoloader
npm install
npm run build
```

Folder `node_modules` tidak perlu ikut diunggah — yang dipakai
hanya hasil `npm run build` di `public/build`.

---

## 3. Menyiapkan `.env`

Salin `.env.example` menjadi `.env`, lalu **ubah yang ini**:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://alamat-situsmu.com
```

`APP_DEBUG=false` wajib. Kalau dibiarkan `true`, setiap galat
menampilkan jejak lengkap beserta nama tabel dan isi konfigurasi
kepada pengunjung.

Isi juga data basis data dan SMTP:

```
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="halo@alamat-situsmu.com"
```

Tanpa SMTP, fitur **lupa kata sandi** tidak berfungsi untuk
pengguna lain.

Lalu buat kunci aplikasi:

```bash
php artisan key:generate
```

---

## 4. Menyiapkan basis data

```bash
php artisan migrate --force
php artisan db:seed --force
```

`--force` diperlukan karena di mode produksi Laravel meminta
konfirmasi sebelum menyentuh basis data.

Seeder mengisi: jalur pembelajaran, 50 bab Minna no Nihongo,
261 kanji, dan 208 huruf kana.

---

## 5. Akun pengelola

Daftarkan akun lewat halaman **Daftar**, lalu jadikan pengelola:

```bash
php artisan tinker --execute="App\Models\User::where('email','...')->update(['is_admin' => true]);"
```

Untuk mengganti kata sandinya kemudian:

```bash
php artisan admin:password
```

---

## 6. Mempercepat

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Ulangi ketiganya setiap kali `.env` atau kode diubah. Kalau
tidak, perubahannya tidak terbaca.

---

## 7. Izin folder

Dua folder ini harus bisa ditulisi oleh web server:

```
storage/
bootstrap/cache/
```

Pada hosting berbasis Linux biasanya:

```bash
chmod -R 775 storage bootstrap/cache
```

---

## 8. Akar dokumen

Arahkan akar dokumen ke folder **`public/`**, bukan ke akar
proyek. Kalau tidak bisa diubah (umum pada hosting bersama), isi
proyek ditaruh di luar `public_html` dan isi `public/` dipindahkan
ke dalamnya, lalu `index.php` disesuaikan jalurnya.

---

## 9. Setelah live

Unggahan **tidak ikut** di dalam repositori. Jadi setelah situs
berjalan, masuk sebagai pengelola lalu isi lewat panel admin:

- **Pustaka** — buku PDF/EPUB
- **Bahan Soal** — bacaan dokkai dan rekaman choukai
- **Bank Soal** — soal bergaya ujian per tingkat

Batas unggahan juga ditentukan hostingnya. Periksa
`upload_max_filesize` dan `post_max_size` di `php.ini`; kalau
lebih kecil dari ukuran bukumu, unggahan akan gagal tanpa pesan
yang jelas.
