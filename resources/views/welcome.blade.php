@extends('layouts.app')

@section('title', 'Beranda | SHIRUBE')

@section('content')

<div class="page">

    <section class="hero hero-besar hero-bergambar">

        <div class="hero-isi">

            <span class="hero-eyebrow">日本語を学ぼう！</span>

            <h1>
                Belajar Bahasa Jepang<br>
                dari Nol sampai Mahir
            </h1>

            <p>
                SHIRUBE menyusun materi Minna no Nihongo I dan II,
                kanji JLPT, dan kuis latihan dalam satu tempat —
                seluruhnya dalam bahasa Indonesia.
            </p>

            <div class="hero-aksi">
                <a href="{{ route('alur') }}" class="btn btn-terang">
                    Mulai dari Nol
                </a>

                <a href="{{ route('materi') }}"
                   class="btn btn-outline-terang">
                    Pilih Materi Sendiri
                </a>
            </div>

        </div>

        <!-- Hiasan: kartu huruf yang melayang di sisi kanan -->
        <div class="hero-kartu" aria-hidden="true">

            <span class="hero-kartu-sel ka-1">あ<small>a</small></span>
            <span class="hero-kartu-sel ka-2">カ<small>ka</small></span>
            <span class="hero-kartu-sel ka-3">日<small>hari</small></span>
            <span class="hero-kartu-sel ka-4">本<small>buku</small></span>
            <span class="hero-kartu-sel ka-5">ん<small>n</small></span>

        </div>

    </section>

    <!-- Angka-angka isi materi -->
    <section class="section">

        <div class="stat-row">

            @foreach ($statistik as $stat)
                <div class="stat-cell">
                    <strong>{{ $stat['angka'] }}</strong>
                    <span>{{ $stat['label'] }}</span>
                </div>
            @endforeach

        </div>

    </section>

    <section class="section">

        <div class="section-head">
            <div>
                <h2>Tiga Cara Belajar</h2>
                <p>Baca materinya, hafalkan kanjinya, lalu uji dengan kuis.</p>
            </div>
        </div>

        <div class="card-grid">

            <a href="{{ route('kana') }}" class="feature-card">

                <div class="feature-icon ungu">かな</div>

                <h3>Mulai dari Nol</h3>

                <p>
                    Hiragana dan katakana, 208 huruf lengkap dengan
                    tabel dan kartu belajarnya.
                </p>

                <span class="feature-link">Belajar kana →</span>

            </a>

            <a href="{{ route('materi') }}" class="feature-card">

                <div class="feature-icon sakura">文法</div>

                <h3>Materi per Bab</h3>

                <p>
                    Lima puluh bab Minna no Nihongo lengkap dengan
                    kosakata, pola kalimat, dan latihan tiap babnya.
                </p>

                <span class="feature-link">Lihat materi →</span>

            </a>

            <a href="{{ route('kanji') }}" class="feature-card">

                <div class="feature-icon kuning">漢字</div>

                <h3>Belajar Kanji</h3>

                <p>
                    Kanji JLPT N5 dan N4 tersusun per tema,
                    dengan kartu belajar bolak-balik.
                </p>

                <span class="feature-link">Belajar kanji →</span>

            </a>

            <a href="{{ route('kuis') }}" class="feature-card">

                <div class="feature-icon hijau">クイズ</div>

                <h3>Kuis Latihan</h3>

                <p>
                    Kuis kosakata, kanji, dan pola kalimat.
                    Pilih sendiri sumber, arah, dan jumlah soalnya.
                </p>

                <span class="feature-link">Mulai kuis →</span>

            </a>

        </div>

    </section>

    @if ($testimoni->isNotEmpty())

        <section class="section">

            <div class="section-head">
                <div>
                    <h2>Kata Mereka yang Sudah Belajar</h2>
                    <p>Cerita dari pengguna SHIRUBE.</p>
                </div>

                @auth
                    <a href="{{ route('profil') }}#testimoni"
                       class="btn btn-ghost btn-sm">
                        Tulis testimonimu →
                    </a>
                @endauth
            </div>

            <div class="testi-kisi">

                @foreach ($testimoni as $item)
                    <x-testimoni :item="$item" />
                @endforeach

            </div>

        </section>

    @endif

    @guest

        <section class="section">

            <div class="ajakan">

                <div>
                    <h2>Simpan progres belajarmu</h2>
                    <p>
                        Dengan akun gratis, nilai tiap latihan dan kuis
                        tersimpan sehingga kamu tahu bab mana yang
                        perlu diulang.
                    </p>
                </div>

                <div class="hero-aksi">
                    <a href="{{ route('register') }}" class="btn btn-primary">
                        Daftar Gratis
                    </a>

                    <a href="{{ route('login') }}" class="btn btn-ghost">
                        Sudah punya akun
                    </a>
                </div>

            </div>

        </section>

    @endguest

</div>

@endsection
