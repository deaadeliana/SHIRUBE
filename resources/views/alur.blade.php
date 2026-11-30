@extends('layouts.app')

@section('title', 'Alur Belajar | SHIRUBE')

@section('content')

<div class="page">

    <section class="hero hero-bergambar">

        <div class="hero-isi">

            <span class="hero-eyebrow">SHIRUBE · はじめて</span>

            <h1>Mulai dari Nol,<br>Satu Langkah Sekali</h1>

            <p>
                Belum tahu apa-apa soal bahasa Jepang? Ikuti enam
                langkah ini berurutan. Kanji sengaja ditaruh
                belakangan — jauh lebih mudah menempel kalau
                katanya sudah kamu kenal lebih dulu.
            </p>

            @auth
                <p class="alur-ringkas">
                    {{ $jumlahSelesai }} dari {{ count($langkah) }}
                    langkah selesai
                </p>
            @else
                <div class="hero-aksi">
                    <a href="{{ route('register') }}" class="btn btn-terang">
                        Daftar Gratis
                    </a>

                    <a href="{{ route('kana') }}"
                       class="btn btn-outline-terang">
                        Langsung Lihat Hiragana
                    </a>
                </div>
            @endauth

        </div>

        <div class="hero-kartu" aria-hidden="true">
            <span class="hero-kartu-sel ka-1">あ<small>1</small></span>
            <span class="hero-kartu-sel ka-2">ア<small>2</small></span>
            <span class="hero-kartu-sel ka-3">文<small>3</small></span>
            <span class="hero-kartu-sel ka-4">漢<small>4</small></span>
            <span class="hero-kartu-sel ka-5">試<small>6</small></span>
        </div>

    </section>

    @guest
        <p class="panel alur-catatan">
            Tanpa akun kamu tetap bisa belajar, tapi
            <a href="{{ route('register') }}">dengan akun gratis</a>
            tiap langkah di bawah akan menandai sendiri saat
            kamu sudah menuntaskannya.
        </p>
    @endguest

    <section class="section">

        <div class="alur-jalur">

            @foreach ($langkah as $i => $item)

                @php
                    $aktif = $berjalan === $i;
                @endphp

                <article class="alur-langkah
                            {{ $item['selesai'] ? 'is-selesai' : '' }}
                            {{ $aktif ? 'is-aktif' : '' }}">

                    <div class="alur-tanda">

                        <span class="alur-bulat">
                            @if ($item['selesai'])
                                ✓
                            @else
                                {{ $item['nomor'] }}
                            @endif
                        </span>

                        @unless ($loop->last)
                            <span class="alur-garis"></span>
                        @endunless

                    </div>

                    <div class="alur-kartu">

                        <div class="alur-kepala">

                            <span class="alur-lambang">
                                {{ $item['lambang'] }}
                            </span>

                            <div>
                                <h2>{{ $item['judul'] }}</h2>

                                @if ($aktif)
                                    <span class="alur-lencana">
                                        Langkahmu sekarang
                                    </span>
                                @elseif ($item['selesai'])
                                    <span class="alur-lencana is-selesai">
                                        Selesai
                                    </span>
                                @endif
                            </div>

                        </div>

                        <p class="alur-alasan">{{ $item['alasan'] }}</p>

                        <p class="alur-target">
                            <strong>Target:</strong> {{ $item['target'] }}
                        </p>

                        @auth
                            @if (isset($item['kemajuan']))
                                <p class="alur-kemajuan">
                                    Kemajuanmu: {{ $item['kemajuan'] }}
                                </p>
                            @elseif ($item['nilai'] !== null)
                                <p class="alur-kemajuan">
                                    Nilai terbaikmu: {{ $item['nilai'] }}
                                </p>
                            @endif
                        @endauth

                        <div class="alur-aksi">

                            @foreach ($item['tautan'] as [$teks, $url])
                                <a href="{{ $url }}"
                                   class="btn btn-ghost btn-sm">
                                    {{ $teks }}
                                </a>
                            @endforeach

                            @if ($item['latihan'])

                                <form action="{{ route('kuis.mulai') }}"
                                      method="POST">
                                    @csrf

                                    @foreach ($item['latihan'] as $nama => $isi)
                                        <input type="hidden"
                                               name="{{ $nama }}"
                                               value="{{ $isi }}">
                                    @endforeach

                                    <button type="submit"
                                            class="btn btn-primary btn-sm">
                                        Uji Langkah Ini
                                    </button>
                                </form>

                            @endif

                        </div>

                    </div>

                </article>

            @endforeach

        </div>

    </section>

    <section class="section">

        <div class="ajakan">

            <div>
                <h2>Sudah bisa membaca kana?</h2>

                <p>
                    Lewati saja langkah satu dan dua. Alur ini
                    petunjuk, bukan kunci — semua halaman tetap
                    bisa kamu buka kapan pun.
                </p>
            </div>

            <div class="hero-aksi">
                <a href="{{ route('materi') }}" class="btn btn-primary">
                    Pilih Materi Sendiri
                </a>
            </div>

        </div>

    </section>

</div>

@endsection
