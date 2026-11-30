@extends('layouts.app')

@section('title', $scripts[$script] . ' | SHIRUBE')

@section('content')

<div class="page">

    <section class="hero">

        <span class="hero-eyebrow">SHIRUBE · かな</span>

        <h1>Hiragana dan Katakana</h1>

        <p>
            Langkah pertama belajar bahasa Jepang. Hafalkan dulu
            bentuk dan bunyinya di tabel ini, baru uji ingatanmu
            lewat kartu belajar dan kuis. {{ $jumlah }} huruf
            {{ Str::lower($scripts[$script]) }} tersusun per baris.
        </p>

        <div class="hero-aksi">
            <a href="{{ route('kana.belajar', ['script' => $script]) }}"
               class="btn btn-primary">
                Mulai Kartu Belajar
            </a>

            <a href="{{ route('tulis') }}" class="btn btn-terang">
                Latihan Menulis
            </a>

            <a href="{{ route('kuis') }}" class="btn btn-outline-terang">
                Uji dengan Kuis
            </a>
        </div>

    </section>

    <!-- Pilihan aksara dan pencarian -->
    <div class="kanji-toolbar">

        <div class="level-tabs">

            @foreach ($scripts as $kode => $nama)
                <a href="{{ route('kana', ['script' => $kode]) }}"
                   class="level-tab {{ $kode === $script ? 'is-active' : '' }}">
                    {{ $nama }}
                    <span>{{ $jumlahPerScript[$kode] ?? 0 }} huruf</span>
                </a>
            @endforeach

        </div>

        <x-cari target=".kana-sel"
                grup="[data-kelompok]"
                kosong="#kana-kosong"
                label="huruf"
                placeholder="Cari huruf atau cara bacanya…" />

    </div>

    <p class="panel cari-kosong" id="kana-kosong" hidden>
        Tidak ada huruf yang cocok dengan pencarianmu.
    </p>

    @foreach ($namaKelompok as $kode => $nama)

        @continue(! isset($kelompok[$kode]))

        @php
            $baris = $kelompok[$kode];
            $isiKelompok = $baris->flatten();
        @endphp

        <section class="section kana-kelompok" data-kelompok>

            <div class="section-head">

                <div>
                    <h2>{{ $nama }}</h2>

                    <p>
                        {{ $isiKelompok->count() }} huruf
                        @if ($kode === 'gojuon')
                            · bunyi dasar
                        @elseif ($kode === 'dakuten')
                            · berpenanda " atau °
                        @else
                            · gabungan dengan ya, yu, yo kecil
                        @endif
                    </p>
                </div>

                <a href="{{ route('kana.belajar', [
                        'script' => $script,
                        'kelompok' => $kode,
                   ]) }}"
                   class="btn btn-ghost btn-sm">
                    Belajar kelompok ini →
                </a>

            </div>

            <div class="kana-tabel">

                @foreach ($baris as $namaBaris => $huruf)

                    <div class="kana-baris">

                        <span class="kana-baris-label">
                            {{ Str::upper($namaBaris) }}
                        </span>

                        <div class="kana-baris-isi">

                            @foreach ($huruf as $kana)

                                <article class="kana-sel"
                                         data-cari-teks="{{ Str::lower(
                                             $kana->character . ' ' . $kana->romaji
                                         ) }}">

                                    <span class="kana-huruf">
                                        {{ $kana->character }}
                                    </span>

                                    <span class="kana-romaji">
                                        {{ $kana->romaji }}
                                    </span>

                                </article>

                            @endforeach

                        </div>

                    </div>

                @endforeach

            </div>

        </section>

    @endforeach

    <section class="section">

        <div class="ajakan">

            <div>
                <h2>Sudah hafal?</h2>

                <p>
                    Uji ingatanmu lewat kuis bagian Moji. Kamu bisa
                    memilih arah soalnya: dari huruf ke cara baca,
                    atau sebaliknya.
                </p>
            </div>

            <div class="hero-aksi">
                <a href="{{ route('kuis') }}" class="btn btn-primary">
                    Buka Kuis
                </a>

                <a href="{{ route('kanji') }}" class="btn btn-ghost">
                    Lanjut ke Kanji
                </a>
            </div>

        </div>

    </section>

</div>

@endsection
