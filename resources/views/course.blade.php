@extends('layouts.app')

@section('title', $course->name . ' | SHIRUBE')

@section('content')

<div class="learning-page">

    <a href="{{ route('materi') }}" class="back-link">
        ← Kembali ke Pilihan Materi
    </a>

    @php
        $jlpt = $course->adalahJlpt();
    @endphp

    <section class="learning-banner">

        <span>
            SHIRUBE · {{ $jlpt ? '日本語能力試験' : 'みんなの日本語' }}
        </span>

        <h1>{{ $course->name }}</h1>

        <p>{{ $course->description }}</p>

    </section>

    <section class="learning-section">

        <div class="learning-heading">

            <h2>
                {{ $jlpt ? 'Pilih Bagian Ujian' : 'Pilih Buku Pembelajaran' }}
            </h2>

            <p>
                @if ($jlpt)
                    Materi {{ strtoupper($course->tingkat()) }} dibagi
                    menjadi lima bagian, sama seperti pembagian di
                    ujian JLPT. Tiap bagian berisi bab beserta
                    latihan soalnya.
                @else
                    Mulai dari Buku I untuk mempelajari
                    dasar-dasar bahasa Jepang.
                @endif
            </p>

        </div>

        <div class="learning-grid">

            @forelse ($books as $book)

                <article class="learning-card">

                    <div class="learning-symbol
                        {{ $loop->iteration % 2 ? 'sakura' : 'biru' }}">
                        {{ $book->lambang() }}
                    </div>

                    <h3>{{ $book->title }}</h3>

                    <p>{{ $book->description }}</p>

                    @if ($book->is_available && $book->available_chapters_count > 0)

                        <p class="learning-meta">
                            {{ $book->available_chapters_count }}
                            dari {{ $book->chapters_count }} bab
                            sudah tersedia
                        </p>

                        <a href="{{ route('materi.book', [
                                'course' => $course,
                                'book' => $book,
                           ]) }}"
                           class="learning-link">
                            Lihat Daftar Bab →
                        </a>

                    @else

                        <span class="learning-disabled">
                            Segera Hadir
                        </span>

                    @endif

                </article>

            @empty

                <p>Belum ada buku pembelajaran.</p>

            @endforelse

        </div>

    </section>

</div>

@endsection
