@extends('layouts.app')

@section('title', $course->name . ' | SHIRUBE')

@section('content')

<div class="page">

    <a href="{{ route('materi') }}" class="back-link">
        ← Kembali ke Pilihan Materi
    </a>

    <section class="hero">

        <span class="hero-eyebrow">SHIRUBE · 日本語能力試験</span>

        <h1>Persiapan {{ $course->name }}</h1>

        <p>
            Lima bagian yang diuji di {{ strtoupper($level) }}.
            Tiap baris menunjukkan bahan yang sudah ada dan
            tombolnya langsung memulai latihan bagian itu.
        </p>

        <div class="hero-aksi">
            <a href="{{ route('kuis') }}" class="btn btn-outline-terang">
                Atur kuis sendiri
            </a>
        </div>

    </section>

    <section class="section">

        <div class="section-head">
            <div>
                <h2>Daftar Periksa {{ strtoupper($level) }}</h2>

                <p>
                    {{ $jumlahSiap }} dari {{ count($bagian) }} bagian
                    sudah ada bahannya.
                    @guest
                        <a href="{{ route('login') }}">Masuk</a>
                        untuk melihat progresmu di tiap bagian.
                    @endguest
                </p>
            </div>
        </div>

        <div class="jlpt-daftar">

            @foreach ($bagian as $item)

                @php
                    $ada = $item['jumlah'] > 0;
                    $nilai = $nilaiTerbaik[$item['jenisKuis']] ?? null;
                @endphp

                <article class="jlpt-baris {{ $ada ? '' : 'is-kosong' }}">

                    <div class="jlpt-lambang">{{ $item['lambang'] }}</div>

                    <div class="jlpt-isi">

                        <h3>
                            {{ $item['nama'] }}
                            <span>· {{ $item['judul'] }}</span>
                        </h3>

                        @if ($ada)

                            <p class="jlpt-rincian">
                                {{ implode(' · ', $item['rincian']) }}
                            </p>

                        @else

                            <p class="jlpt-rincian">{{ $item['kosong'] }}</p>

                        @endif

                        @auth
                            @if ($nilai !== null)
                                <p class="jlpt-nilai">
                                    Nilai kuis tertingginya
                                    <strong>{{ $nilai }}</strong>
                                </p>
                            @elseif ($ada)
                                <p class="jlpt-nilai is-belum">
                                    Belum pernah kamu kuis-kan
                                </p>
                            @endif
                        @endauth

                    </div>

                    <div class="jlpt-aksi">

                        @foreach ($item['tautan'] as [$teks, $url])
                            <a href="{{ $url }}" class="btn btn-ghost btn-sm">
                                {{ $teks }}
                            </a>
                        @endforeach

                        {{-- Tombolnya langsung memulai kuis bagian
                             ini, tanpa singgah ke halaman pengaturan --}}
                        @foreach ($item['latihan'] as [$teks, $atur])

                            <form action="{{ route('kuis.mulai') }}"
                                  method="POST">
                                @csrf

                                @foreach ($atur as $nama => $nilaiAtur)
                                    <input type="hidden"
                                           name="{{ $nama }}"
                                           value="{{ $nilaiAtur }}">
                                @endforeach

                                <button type="submit"
                                        class="btn btn-primary btn-sm">
                                    {{ $teks }}
                                </button>
                            </form>

                        @endforeach

                    </div>

                </article>

            @endforeach

        </div>

    </section>

    <section class="section">

        <div class="ajakan">

            <div>
                <h2>Mau belajar berurutan?</h2>

                <p>
                    Jalur Minna no Nihongo menyusun kosakata, pola
                    kalimat, dan latihan bab demi bab — cocok kalau
                    kamu ingin belajar dari awal, bukan mengejar ujian.
                </p>
            </div>

            <div class="hero-aksi">
                <a href="{{ route('materi.course', 'minna-no-nihongo') }}"
                   class="btn btn-primary">
                    Buka Minna no Nihongo
                </a>
            </div>

        </div>

    </section>

</div>

@endsection
