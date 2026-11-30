@extends('layouts.app')

@section('title', $book->title . ' | SHIRUBE')

@section('content')

@php
    $jumlahTersedia = $chapters->where('is_available', true)->count();
@endphp

<div class="learning-page">

    <a href="{{ route('materi.course', $course) }}"
       class="back-link">
        ← Kembali ke {{ $course->name }}
    </a>

    <section class="learning-banner">

        <span>
            SHIRUBE ·
            {{ $book->adalahBagian()
                ? strtoupper($course->tingkat()) . ' · ' . $book->lambang()
                : 'みんなの日本語' }}
        </span>

        <h1>{{ $book->title }}</h1>

        <p>{{ $book->description }}</p>

    </section>

    <section class="learning-section">

        <div class="learning-heading">

            <h2>Daftar Bab Pembelajaran</h2>

            <p>
                @if ($chapters->isEmpty())
                    Bab untuk bagian ini belum disiapkan pengelola.
                @else
                    {{ $jumlahTersedia }} dari {{ $chapters->count() }}
                    bab sudah dapat dipelajari. Pilih bab untuk
                    membuka kosakata, tata bahasa, dan latihan.
                @endif
            </p>

        </div>

        @if ($chapters->isNotEmpty())

            <x-cari target=".learning-card"
                    kosong="#bab-kosong"
                    label="bab"
                    placeholder="Cari nomor atau judul bab…"
                    class="cari cari-lebar" />

            <p class="panel cari-kosong" id="bab-kosong" hidden>
                Tidak ada bab yang cocok dengan pencarianmu.
            </p>

        @endif

        <div class="learning-grid">

            @forelse ($chapters as $chapter)

                @php
                    $nilai = $nilaiTerbaik[$chapter->id] ?? null;
                @endphp

                <article class="learning-card"
                         data-cari-teks="{{ Str::lower(
                             'bab ' . $chapter->chapter_number . ' '
                             . $chapter->title . ' '
                             . $chapter->description
                         ) }}">

                    <div class="learning-symbol
                        {{ $chapter->is_available ? 'sakura' : 'biru' }}">
                        {{ sprintf('%02d', $chapter->chapter_number) }}
                    </div>

                    <h3>
                        Bab {{ $chapter->chapter_number }} —
                        {{ $chapter->title }}
                    </h3>

                    <p>{{ $chapter->description }}</p>

                    @if ($nilai !== null)

                        <p class="learning-badge
                            {{ $nilai >= 70 ? 'is-tuntas' : '' }}">
                            Nilai terbaikmu {{ $nilai }}
                            {{ $nilai >= 70 ? '· tuntas' : '' }}
                        </p>

                    @endif

                    @if ($chapter->is_available)

                        <a href="{{ route('materi.chapter', [
                                'course' => $course,
                                'book' => $book,
                                'chapter' => $chapter,
                           ]) }}"
                           class="learning-link">
                            Mulai Belajar →
                        </a>

                    @else

                        <span class="learning-disabled">
                            Dalam Pengembangan
                        </span>

                    @endif

                </article>

            @empty

                <div class="panel learning-kosong">

                    <h3>Babnya belum disiapkan</h3>

                    <p class="hint" style="margin-top: 8px;">
                        Bagian ini sudah berdiri, tetapi isinya
                        masih kosong. Pengelola menambahkan bab
                        beserta latihannya lewat panel admin.
                    </p>

                    <div class="hero-aksi" style="margin-top: 16px;">
                        <a href="{{ route('materi.course', $course) }}"
                           class="btn btn-ghost btn-sm">
                            ← Bagian lain
                        </a>
                    </div>

                </div>

            @endforelse

        </div>

    </section>

</div>

@endsection
