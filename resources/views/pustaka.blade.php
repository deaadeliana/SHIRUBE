@extends('layouts.app')

@section('title', 'Perpustakaan | SHIRUBE')

@section('content')

<div class="page">

    <section class="hero">

        <span class="hero-eyebrow">SHIRUBE · 図書室</span>

        <h1>Perpustakaan</h1>

        <p>
            Buku, ringkasan, dan kumpulan soal yang disiapkan
            pengelola. Dibaca langsung di peramban, tanpa perlu
            diunduh.
        </p>

    </section>

    @if ($totalBuku === 0)

        <p class="panel">
            Rak masih kosong. Pengelola belum mengunggah buku
            apa pun. Coba lihat <a href="{{ route('materi') }}">materi
            bab</a> dulu sambil menunggu.
        </p>

    @else

        <div class="kanji-toolbar">

            <div class="level-tabs">

                <a href="{{ route('pustaka') }}"
                   class="level-tab {{ $kategori ? '' : 'is-active' }}">
                    Semua
                    <span>{{ $totalBuku }} buku</span>
                </a>

                @foreach ($daftarKategori as $kode => $label)

                    @continue(($jumlahPerKategori[$kode] ?? 0) === 0)

                    <a href="{{ route('pustaka', ['kategori' => $kode]) }}"
                       class="level-tab {{ $kode === $kategori ? 'is-active' : '' }}">
                        {{ $label }}
                        <span>{{ $jumlahPerKategori[$kode] }} buku</span>
                    </a>

                @endforeach

            </div>

            <x-cari target=".pustaka-kartu"
                    kosong="#pustaka-kosong"
                    label="buku"
                    placeholder="Cari judul, penulis, atau tingkat…" />

        </div>

        <p class="panel cari-kosong" id="pustaka-kosong" hidden>
            Tidak ada buku yang cocok dengan pencarianmu.
        </p>

        <div class="pustaka-rak">

            @forelse ($buku as $item)

                <article class="pustaka-kartu"
                         data-cari-teks="{{ Str::lower(
                             $item->title . ' '
                             . $item->author . ' '
                             . $item->kategoriLabel() . ' '
                             . $item->levelLabel() . ' '
                             . $item->jenis()
                         ) }}">

                    <div class="pustaka-sampul">

                        @if ($item->cover_path)

                            <img src="{{ route('pustaka.sampul', $item) }}"
                                 alt="Sampul {{ $item->title }}"
                                 loading="lazy">

                        @else

                            <span class="pustaka-sampul-huruf">本</span>

                        @endif

                        <span class="pustaka-jenis">{{ $item->jenis() }}</span>

                    </div>

                    <div class="pustaka-isi">

                        <div class="pustaka-label">

                            <span class="pustaka-kategori">
                                {{ $item->kategoriLabel() }}
                            </span>

                            @if ($item->levelLabel())
                                <span class="pustaka-level">
                                    {{ $item->levelLabel() }}
                                </span>
                            @endif

                        </div>

                        <h2>{{ $item->title }}</h2>

                        @if ($item->author)
                            <p class="pustaka-penulis">{{ $item->author }}</p>
                        @endif

                        @if ($item->description)
                            <p class="pustaka-ringkas">{{ $item->description }}</p>
                        @endif

                        <div class="pustaka-aksi">

                            <a href="{{ route('pustaka.baca', $item) }}"
                               class="btn btn-primary btn-sm"
                               target="_blank"
                               rel="noopener">
                                Baca Buku
                            </a>

                            <span class="pustaka-ukuran">
                                {{ $item->ukuran() }}
                            </span>

                        </div>

                    </div>

                </article>

            @empty

                <p class="panel">
                    Belum ada buku pada kelompok ini.
                    <a href="{{ route('pustaka') }}">Lihat semua</a>.
                </p>

            @endforelse

        </div>

    @endif

</div>

@endsection
