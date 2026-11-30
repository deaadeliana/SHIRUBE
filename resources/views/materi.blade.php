@extends('layouts.app')

@section('title', 'Materi | SHIRUBE')

@section('content')

@php
    // Lambang dan warna kartu untuk tiap jalur pembelajaran
    $tampilan = [
        'minna-no-nihongo' => ['simbol' => 'みんな', 'warna' => 'sakura'],
        'jlpt-n5' => ['simbol' => 'N5', 'warna' => 'biru'],
        'jlpt-n4' => ['simbol' => 'N4', 'warna' => 'hijau'],
        'jlpt-n3' => ['simbol' => 'N3', 'warna' => 'kuning'],
        'jlpt-n2' => ['simbol' => 'N2', 'warna' => 'ungu'],
        'jlpt-n1' => ['simbol' => 'N1', 'warna' => 'peach'],
    ];
@endphp

<div class="learning-page">

    <!-- Banner utama -->
    <section class="learning-banner">

        <span>SHIRUBE · 日本語学習</span>

        <h1>Pilih Jalur Belajarmu</h1>

        <p>
            Mulai dari Minna no Nihongo atau
            pilih pembelajaran sesuai level JLPT.
        </p>

    </section>

    <!-- Pintasan kanji dan kuis -->
    <section class="learning-section">

        <div class="learning-heading">
            <h2>Latihan Cepat</h2>
            <p>Asah ingatanmu tanpa harus membuka bab satu per satu.</p>
        </div>

        <div class="learning-grid">

            <article class="learning-card">

                <div class="learning-symbol sakura">かな</div>

                <h3>Hiragana &amp; Katakana</h3>

                <p>
                    Mulai dari sini kalau kamu benar-benar baru.
                    Tabel lengkap beserta kartu belajarnya.
                </p>

                <a href="{{ route('kana') }}" class="learning-link">
                    Belajar Kana →
                </a>

            </article>

            <article class="learning-card">

                <div class="learning-symbol ungu">書</div>

                <h3>Latihan Menulis</h3>

                <p>
                    Urutan coretan hiragana, katakana, dan kanji.
                    Lihat contohnya, lalu jiplak sendiri.
                </p>

                <a href="{{ route('tulis') }}" class="learning-link">
                    Mulai Menulis →
                </a>

            </article>

            <article class="learning-card">

                <div class="learning-symbol kuning">漢字</div>

                <h3>Daftar Kanji</h3>

                <p>
                    Kanji dasar JLPT N5 beserta cara baca,
                    arti, dan contoh katanya.
                </p>

                <a href="{{ route('kanji') }}" class="learning-link">
                    Lihat Kanji →
                </a>

            </article>

            <article class="learning-card">

                <div class="learning-symbol hijau">クイズ</div>

                <h3>Kuis</h3>

                <p>
                    Kuis kosakata, kanji, dan pola kalimat.
                    Pilih sendiri sumber dan arah soalnya.
                </p>

                <a href="{{ route('kuis') }}" class="learning-link">
                    Mulai Kuis →
                </a>

            </article>

        </div>

    </section>

    <!-- Daftar pembelajaran -->
    <section class="learning-section">

        <div class="learning-heading">

            <h2>Jelajahi Pembelajaran</h2>

            <p>
                Pilih jalur pembelajaran
                yang ingin kamu pelajari.
            </p>

        </div>

        <div class="learning-grid">

            @forelse ($courses as $course)

                @php
                    $info = $tampilan[$course->slug] ?? [
                        'simbol' => '本',
                        'warna' => 'biru',
                    ];
                @endphp

                <article class="learning-card">

                    <div class="learning-symbol {{ $info['warna'] }}">
                        {{ $info['simbol'] }}
                    </div>

                    <h3>{{ $course->name }}</h3>

                    <p>{{ $course->description }}</p>

                    @if ($course->is_available)

                        <a href="{{ route('materi.course', $course) }}"
                           class="learning-link">
                            Jelajahi Materi →
                        </a>

                    @else

                        <span class="learning-disabled">
                            Segera Hadir
                        </span>

                    @endif

                </article>

            @empty

                <p>
                    Belum ada materi pembelajaran
                    yang tersedia.
                </p>

            @endforelse

        </div>

    </section>

</div>

@endsection
