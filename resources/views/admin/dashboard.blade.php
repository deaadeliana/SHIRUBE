
@extends('layouts.admin')

@section('title', 'Dashboard Admin | SHIRUBE')

@section('content')

<div class="admin-dashboard-page">

    <div class="admin-dashboard-heading">

        <div>
            <span class="admin-eyebrow">
                SHIRUBE ADMIN PANEL
            </span>

            <h1>Dashboard Administrator</h1>

            <p>
                Selamat datang, {{ auth()->user()->name }}.
                Kelola konten pembelajaran dari satu tempat.
            </p>
        </div>

    </div>

    <div class="admin-dashboard-grid">

        <!-- KARTU 1: KELOLA PEMBELAJARAN -->
        <article class="admin-feature-card">

            <div class="admin-feature-symbol">
                本
            </div>

            <h2>Kelola Pembelajaran</h2>

            <p>
                Kelola jalur Minna no Nihongo
                dan JLPT N5–N1.
            </p>

            
            <a href="{{ route('admin.materials.index') }}"
            class="admin-card-link">
                Lihat Buku dan Bab →
            </a>


        </article>


        <!-- KARTU 2: KELOLA MATERI -->
        <article class="admin-feature-card">

            <div class="admin-feature-symbol">
                文
            </div>

            <h2>Kelola Materi</h2>

            <p>
                Tambah dan edit kosakata,
                tata bahasa, dan isi bab.
            </p>

            <div class="admin-material-links">

                <a href="{{ route('admin.materials.index') }}"
                   class="admin-card-link">
                    Pilih Bab lalu Kelola Materi →
                </a>

            </div>

        </article>


        <!-- KARTU 3: KELOLA KUIS -->
        <article class="admin-feature-card">

            <div class="admin-feature-symbol">
                問
            </div>

            <h2>Kelola Kuis</h2>

            <p>
                Siapkan soal latihan pilihan ganda
                dan isian singkat untuk tiap bab.
            </p>

            <div class="admin-material-links">

                <a href="{{ route('admin.materials.index') }}"
                   class="admin-card-link">
                    Kelola Soal Latihan →
                </a>

            </div>

        </article>


        <!-- KARTU 4: KELOLA KANJI -->
        <article class="admin-feature-card">

            <div class="admin-feature-symbol">
                漢
            </div>

            <h2>Kelola Kanji</h2>

            <p>
                Tambah dan edit kanji beserta
                cara baca serta contoh katanya.
            </p>

            <div class="admin-material-links">

                <a href="{{ route('admin.kanji.index') }}"
                   class="admin-card-link">
                    Kelola Kanji →
                </a>

            </div>

        </article>


        <!-- KARTU 5: BANK SOAL JLPT -->
        <article class="admin-feature-card">

            <div class="admin-feature-symbol">試</div>

            <h2>Bank Soal JLPT</h2>

            <p>
                Soal bergaya ujian per tingkat untuk
                Moji, Goi, dan Bunpou.
            </p>

            <div class="admin-material-links">

                <a href="{{ route('admin.bank.create') }}"
                   class="admin-card-link">
                    Tulis Soal →
                </a>

                <a href="{{ route('admin.bank.index') }}"
                   class="admin-card-link">
                    Kelola Bank Soal →
                </a>

            </div>

        </article>


        <!-- KARTU 6: DOKKAI DAN CHOUKAI -->
        <article class="admin-feature-card">

            <div class="admin-feature-symbol">聴</div>

            <h2>Dokkai &amp; Choukai</h2>

            <p>
                Teks bacaan dan rekaman menyimak
                beserta soal-soalnya.
            </p>

            <div class="admin-material-links">

                <a href="{{ route('admin.bahan.index', 'dokkai') }}"
                   class="admin-card-link">
                    Bahan Bacaan →
                </a>

                <a href="{{ route('admin.bahan.index', 'choukai') }}"
                   class="admin-card-link">
                    Rekaman Menyimak →
                </a>

            </div>

        </article>


        <!-- KARTU 6: PERPUSTAKAAN -->
        <article class="admin-feature-card">

            <div class="admin-feature-symbol">図</div>

            <h2>Perpustakaan</h2>

            <p>
                Unggah buku PDF atau EPUB agar
                bisa dibaca pengguna.
            </p>

            <div class="admin-material-links">

                <a href="{{ route('admin.pustaka.create') }}"
                   class="admin-card-link">
                    Unggah Buku →
                </a>

                <a href="{{ route('admin.pustaka.index') }}"
                   class="admin-card-link">
                    Kelola Koleksi →
                </a>

            </div>

        </article>


        <!-- KARTU 6: PANTAU PENGGUNA -->
        <article class="admin-feature-card">

            <div class="admin-feature-symbol">人</div>

            <h2>Pantau Pengguna</h2>

            <p>
                Lihat siapa yang belajar dan
                sejauh mana progres tiap pengguna.
            </p>

            <div class="admin-material-links">

                <a href="{{ route('admin.pengguna.index') }}"
                   class="admin-card-link">
                    Lihat Pengguna →
                </a>

            </div>

        </article>


        <!-- KARTU 7: LAPORAN DAN TESTIMONI -->
        <article class="admin-feature-card">

            <div class="admin-feature-symbol">声</div>

            <h2>Masukan Pengguna</h2>

            <p>
                Laporan kekeliruan materi dan
                testimoni yang menunggu ditinjau.
            </p>

            <div class="admin-material-links">

                <a href="{{ route('admin.laporan.index') }}"
                   class="admin-card-link">
                    Laporan →
                </a>

                <a href="{{ route('admin.testimoni.index') }}"
                   class="admin-card-link">
                    Testimoni →
                </a>

            </div>

        </article>

    </div>

</div>

@endsection