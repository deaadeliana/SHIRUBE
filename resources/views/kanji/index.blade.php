@extends('layouts.app')

@section('title', 'Kanji ' . strtoupper($level) . ' | SHIRUBE')

@section('content')

<div class="page">

    <section class="hero">

        <span class="hero-eyebrow">SHIRUBE · 漢字</span>

        <h1>Belajar Kanji</h1>

        <p>
            Pelajari dulu arti dan cara bacanya di sini, baru uji
            ingatanmu lewat kuis. {{ $jumlah }} kanji tingkat
            {{ strtoupper($level) }} tersusun per tema.
        </p>

        <div class="hero-aksi">
            <a href="{{ route('kanji.belajar', ['level' => $level]) }}"
               class="btn btn-primary">
                Mulai Kartu Belajar
            </a>

            <a href="{{ route('tulis', ['huruf' => $kelompok->flatten()->first()?->character]) }}"
               class="btn btn-terang">
                Latihan Menulis
            </a>

            <a href="{{ route('kuis') }}" class="btn btn-outline-terang">
                Uji dengan Kuis
            </a>
        </div>

    </section>

    <!-- Pilihan tingkat dan pencarian dalam satu baris -->
    <div class="kanji-toolbar">

        <div class="level-tabs">

            @foreach ($levels as $kode => $label)
                <a href="{{ route('kanji', ['level' => $kode]) }}"
                   class="level-tab {{ $kode === $level ? 'is-active' : '' }}">
                    {{ $label }}
                    <span>{{ $jumlahPerLevel[$kode] ?? 0 }} kanji</span>
                </a>
            @endforeach

        </div>

        <x-cari target=".kanji-card"
                grup="[data-kelompok]"
                kosong="#kanji-kosong"
                label="kanji"
                placeholder="Cari kanji, arti, atau cara baca…" />

    </div>

    <p class="panel cari-kosong" id="kanji-kosong" hidden>
        Tidak ada kanji yang cocok dengan pencarianmu.
    </p>

    @forelse ($kelompok as $kategori => $daftar)

        <section class="section kanji-kelompok" data-kelompok>

            <div class="section-head">

                <div>
                    <h2>{{ $kategori ?: 'Lain-lain' }}</h2>
                    <p>{{ $daftar->count() }} kanji</p>
                </div>

                <a href="{{ route('kanji.belajar', [
                        'level' => $level,
                        'kategori' => $kategori,
                   ]) }}"
                   class="btn btn-ghost btn-sm">
                    Belajar tema ini →
                </a>

            </div>

            <div class="kanji-grid">

                @foreach ($daftar as $kanji)

                    <article class="kanji-card"
                             data-cari-teks="{{ Str::lower(
                                 $kanji->character . ' '
                                 . $kanji->kunyomi . ' '
                                 . $kanji->onyomi . ' '
                                 . $kanji->meaning . ' '
                                 . $kanji->example_reading . ' '
                                 . $kanji->category
                             ) }}">

                        <div class="kanji-char">{{ $kanji->character }}</div>

                        <div class="kanji-body">

                            <strong>{{ $kanji->meaning }}</strong>

                            <p class="kanji-yomi">
                                @if ($kanji->kunyomi)
                                    <span class="kun">{{ $kanji->kunyomi }}</span>
                                @endif

                                @if ($kanji->onyomi)
                                    <span class="on">{{ $kanji->onyomi }}</span>
                                @endif
                            </p>

                            @if ($kanji->example)
                                <p class="kanji-rei">
                                    {{ $kanji->example }}
                                    <small>
                                        {{ $kanji->example_reading }} ·
                                        {{ $kanji->example_meaning }}
                                    </small>
                                </p>
                            @endif

                        </div>

                    </article>

                @endforeach

            </div>

        </section>

    @empty

        <div class="panel">Belum ada kanji untuk tingkat ini.</div>

    @endforelse

</div>

@endsection
