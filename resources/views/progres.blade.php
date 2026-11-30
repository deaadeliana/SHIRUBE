@extends('layouts.app')

@section('title', 'Progres Belajar | SHIRUBE')

@section('content')

<div class="page">

    @if (session('success'))
        <div class="admin-success">{{ session('success') }}</div>
    @endif

    <!-- 1 · SUDAH SEJAUH MANA -->
    <section class="prog-utama">

        <div class="prog-utama-teks">

            <span class="hero-eyebrow">SHIRUBE · がんばって</span>

            <h1>Halo, {{ Str::before($user->name, ' ') }}</h1>

            <p>
                Kamu sudah menuntaskan
                <strong>{{ $babTuntas }} dari {{ $totalBab }} bab</strong>
                yang tersedia.
            </p>

            <div class="prog-bar" role="img"
                 aria-label="{{ $persen }} persen bab tuntas">
                <div class="prog-bar-isi" style="width: {{ $persen }}%"></div>
            </div>

            <small>{{ $persen }}% selesai</small>

            <div class="streak {{ $user->streakHidup() ? 'is-hidup' : '' }}">

                <span class="streak-api" aria-hidden="true">🔥</span>

                <div class="streak-teks">

                    @if ($user->streakHidup())
                        <strong>
                            {{ $user->streak_hari }} hari berturut-turut
                        </strong>

                        <span>
                            @if ($user->aktif_terakhir->isToday())
                                Hari ini sudah tercatat. Sampai jumpa besok.
                            @else
                                Buka lagi hari ini supaya tidak putus.
                            @endif

                            @if ($user->streak_terpanjang > $user->streak_hari)
                                Rekormu {{ $user->streak_terpanjang }} hari.
                            @endif
                        </span>
                    @else
                        <strong>Mulai rentetan harimu</strong>

                        <span>
                            Buka SHIRUBE tiap hari dan hitungannya jalan.
                            @if ($user->streak_terpanjang > 0)
                                Rekormu {{ $user->streak_terpanjang }} hari.
                            @endif
                        </span>
                    @endif

                </div>

            </div>

        </div>

        <div class="prog-cincin"
             style="--persen: {{ $persen }}"
             role="img"
             aria-label="{{ $persen }} persen">
            <span>{{ $persen }}<small>%</small></span>
        </div>

    </section>

    <!-- 2 · ANGKA RINGKAS -->
    <section class="section">

        <div class="prog-angka">

            @foreach ($angka as $kotak)
                <div class="prog-angka-sel">
                    <strong>{{ $kotak['angka'] }}</strong>
                    <span>{{ $kotak['label'] }}</span>
                    <small>{{ $kotak['catatan'] }}</small>
                </div>
            @endforeach

        </div>

    </section>

    <!-- 3 · BERIKUTNYA APA -->
    <section class="section">

        <div class="section-head">
            <div>
                <h2>Lanjutkan Belajar</h2>
                <p>Satu langkah berikutnya, dipilihkan untukmu.</p>
            </div>
        </div>

        <div class="prog-lanjut">

            @if ($lanjut)

                @php
                    $bab = $lanjut['chapter'];
                @endphp

                <article class="prog-lanjut-kartu is-utama">

                    <span class="prog-tanda">
                        {{ sprintf('%02d', $bab->chapter_number) }}
                    </span>

                    <div class="prog-lanjut-isi">
                        <small>{{ $bab->book->title }}</small>

                        <strong>
                            Bab {{ $bab->chapter_number }} — {{ $bab->title }}
                        </strong>

                        <p>{{ $lanjut['alasan'] }}</p>
                    </div>

                    <a href="{{ route('materi.chapter', [
                            'course' => 'minna-no-nihongo',
                            'book' => $bab->book->slug,
                            'chapter' => $bab->slug,
                       ]) }}"
                       class="btn btn-primary">
                        {{ $lanjut['nilai'] !== null ? 'Coba Lagi' : 'Buka Bab' }}
                    </a>

                </article>

            @else

                <article class="prog-lanjut-kartu is-utama">

                    <span class="prog-tanda">済</span>

                    <div class="prog-lanjut-isi">
                        <small>Minna no Nihongo</small>
                        <strong>Semua bab sudah tuntas</strong>
                        <p>Jaga ingatanmu dengan kuis acak.</p>
                    </div>

                    <a href="{{ route('kuis') }}" class="btn btn-primary">
                        Mulai Kuis
                    </a>

                </article>

            @endif

            <article class="prog-lanjut-kartu">

                <span class="prog-tanda is-lembut">ク</span>

                <div class="prog-lanjut-isi">
                    <small>Latihan cepat</small>
                    <strong>Kuis acak</strong>
                    <p>Kosakata, kanji, atau pola kalimat.</p>
                </div>

                <a href="{{ route('kuis') }}" class="btn btn-ghost">
                    Atur Kuis
                </a>

            </article>

            <article class="prog-lanjut-kartu">

                <span class="prog-tanda is-lembut">漢</span>

                <div class="prog-lanjut-isi">
                    <small>Hafalan</small>
                    <strong>Kartu kanji</strong>
                    <p>Bolak-balik kartu per tema.</p>
                </div>

                <a href="{{ route('kanji.belajar') }}" class="btn btn-ghost">
                    Buka Kartu
                </a>

            </article>

        </div>

    </section>

    <!-- 4 · AKTIVITAS TERAKHIR -->
    <section class="section">

        <div class="section-head">
            <div>
                <h2>Aktivitas Terakhir</h2>
                <p>Latihan bab dan kuis, yang terbaru di atas.</p>
            </div>
        </div>

        @if ($aktivitas->isEmpty())

            <div class="prog-kosong">
                <p>Belum ada yang kamu kerjakan.</p>

                <div class="hero-aksi">
                    <a href="{{ route('materi') }}" class="btn btn-primary">
                        Mulai dari Bab 1
                    </a>

                    <a href="{{ route('kuis') }}" class="btn btn-ghost">
                        Atau coba kuis
                    </a>
                </div>
            </div>

        @else

            <ol class="prog-garis">

                @foreach ($aktivitas as $item)

                    <li class="prog-garis-baris">

                        <span class="prog-garis-ikon
                            {{ $item['nilai'] >= $nilaiTuntas ? 'is-baik' : '' }}">
                            {{ $item['ikon'] }}
                        </span>

                        <div class="prog-garis-isi">
                            <small>{{ $item['jenis'] }}</small>
                            <strong>{{ $item['judul'] }}</strong>
                            <p>{{ $item['detail'] }}</p>
                        </div>

                        <div class="prog-garis-nilai">
                            <span class="{{ $item['nilai'] >= $nilaiTuntas
                                ? 'is-baik' : '' }}">
                                {{ $item['nilai'] }}
                            </span>

                            <small>
                                {{ $item['waktu']->diffForHumans() }}
                            </small>
                        </div>

                        <a href="{{ $item['tautan'] }}"
                           class="prog-garis-tautan"
                           aria-label="Buka {{ $item['judul'] }}">→</a>

                    </li>

                @endforeach

            </ol>

        @endif

    </section>

    <!-- 5 · RINCIAN PER BAB -->
    @if ($daftar->isNotEmpty())

        <section class="section">

            <div class="section-head">
                <div>
                    <h2>Nilai Tiap Bab</h2>
                    <p>
                        Nilai terbaik dari latihan di halaman bab.
                        Bab dianggap tuntas mulai nilai {{ $nilaiTuntas }}.
                    </p>
                </div>
            </div>

            @foreach ($daftar as $judulBuku => $baris)

                <h3 class="prog-judul-buku">{{ $judulBuku }}</h3>

                <div class="prog-bab-kisi">

                    @foreach ($baris as $item)

                        @php
                            $bab = $item['chapter'];
                        @endphp

                        <a href="{{ route('materi.chapter', [
                                'course' => 'minna-no-nihongo',
                                'book' => $bab->book->slug,
                                'chapter' => $bab->slug,
                           ]) }}#latihan"
                           class="prog-bab {{ $item['tuntas'] ? 'is-tuntas' : '' }}">

                            <span class="prog-bab-nilai">{{ $item['nilai'] }}</span>

                            <span class="prog-bab-teks">
                                <strong>Bab {{ $bab->chapter_number }}</strong>
                                <small>{{ $bab->title }}</small>
                            </span>

                            <span class="prog-bab-status">
                                {{ $item['tuntas'] ? 'Tuntas' : 'Belum tuntas' }}
                                · {{ $item['percobaan'] }}x
                            </span>

                        </a>

                    @endforeach

                </div>

            @endforeach

        </section>

    @endif

</div>

@endsection
