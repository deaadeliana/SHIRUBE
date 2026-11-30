@extends('layouts.app')

@section('title', 'Bab ' . $chapter->chapter_number . ' | SHIRUBE')

@section('content')

@php
    $hasil = session('hasilLatihan');
@endphp

<div class="lesson-page">

    <a href="{{ route('materi.book', [
            'course' => $course,
            'book' => $book,
       ]) }}"
       class="lesson-back">
        ← Kembali ke Daftar Bab
    </a>

    <!-- BANNER BAB -->
    <section class="lesson-hero">

        <span class="lesson-label">
            {{ Str::upper($book->title) }} ·
            BAB {{ $chapter->chapter_number }}
        </span>

        <h1>{{ $chapter->title }}</h1>

        <p>{{ $chapter->description }}</p>

        @if ($grammarPoints->isNotEmpty())

            <div class="lesson-japanese">

                <strong>
                    {{ $grammarPoints->first()->example_japanese }}
                </strong>

                <span>
                    {{ $grammarPoints->first()->example_meaning }}
                </span>

            </div>

        @endif

    </section>

    <!-- KOSAKATA -->
    <section class="lesson-section" id="kosakata">

        <div class="lesson-heading">

            <span>01 / VOCABULARY</span>

            <h2>ことば — Kosakata</h2>

            <p>
                Pelajari kosakata dasar
                yang digunakan dalam bab ini.
            </p>

        </div>

        <div class="lesson-panel">

            <div class="lesson-table-wrap">

                <table class="lesson-table">

                    <thead>
                        <tr>
                            <th>Bahasa Jepang</th>
                            <th>Romaji</th>
                            <th>Arti</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($vocabularies as $kata)

                            <tr>
                                <td class="jp-text">
                                    {{ $kata->japanese }}
                                </td>

                                <td>{{ $kata->romaji }}</td>

                                <td>{{ $kata->meaning }}</td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="3">
                                    Kosakata belum tersedia.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </section>

    <!-- TATA BAHASA -->
    <section class="lesson-section" id="bunpou">

        <div class="lesson-heading">

            <span>02 / GRAMMAR</span>

            <h2>文法 — Tata Bahasa</h2>

            <p>
                Pahami pola kalimat dasar
                beserta penjelasannya.
            </p>

        </div>

        <div class="lesson-grammar">

            @forelse ($grammarPoints as $pola)

                <article class="lesson-rule">

                    <span>
                        Pola {{ sprintf('%02d', $loop->iteration) }}
                    </span>

                    <h3>{{ $pola->pattern }}</h3>

                    <p>{{ $pola->explanation }}</p>

                    @if ($pola->example_japanese)

                        <div class="lesson-example">

                            <strong>{{ $pola->example_japanese }}</strong>

                            <small>{{ $pola->example_romaji }}</small>

                            <p>{{ $pola->example_meaning }}</p>

                        </div>

                    @endif

                </article>

            @empty

                <div class="lesson-panel">
                    Materi tata bahasa belum tersedia.
                </div>

            @endforelse

        </div>

    </section>

    <!-- LATIHAN -->
    <section class="lesson-section" id="latihan">

        <div class="lesson-heading">

            <span>03 / PRACTICE</span>

            <h2>練習 — Latihan</h2>

            <p>
                Kerjakan latihan berikut,
                lalu periksa jawabanmu.
            </p>

        </div>

        @if ($exercises->isEmpty())

            <div class="lesson-panel">
                Latihan untuk bab ini belum tersedia.
            </div>

        @else

            @if ($hasil)

                <div class="quiz-result
                    {{ $hasil['nilai'] >= 70 ? 'is-good' : 'is-low' }}">

                    <strong>
                        Nilai kamu {{ $hasil['nilai'] }}
                    </strong>

                    <span>
                        {{ $hasil['benar'] }} benar dari
                        {{ $hasil['total'] }} soal.
                        {{ $hasil['nilai'] >= 70
                            ? 'よくできました！Pertahankan.'
                            : 'Pelajari lagi bagian di atas, lalu coba lagi.' }}
                    </span>

                    @if (! empty($hasil['tersimpan']))

                        <span class="quiz-saved">
                            @if (! empty($hasil['rekor_baru']))
                                Rekor baru! Nilai tersimpan di
                            @else
                                Nilai terbaikmu untuk bab ini
                                {{ $hasil['nilai_terbaik'] }}. Tersimpan di
                            @endif
                            <a href="{{ route('progres') }}">progres belajarmu</a>.
                        </span>

                    @elseif (auth()->guest())

                        <span class="quiz-saved">
                            <a href="{{ route('login') }}">Masuk</a>
                            atau
                            <a href="{{ route('register') }}">daftar</a>
                            untuk menyimpan nilaimu.
                        </span>

                    @endif

                </div>

            @endif

            <form method="POST"
                  action="{{ route('materi.chapter.practice', [
                      'course' => $course,
                      'book' => $book,
                      'chapter' => $chapter,
                  ]) }}"
                  class="quiz-form">

                @csrf

                @foreach ($exercises as $exercise)

                    @php
                        $periksa = $hasil['detail'][$exercise->id] ?? null;
                        $dijawab = old('jawaban.' . $exercise->id);
                    @endphp

                    <article class="quiz-item
                        @if ($periksa)
                            {{ $periksa['tepat'] ? 'is-correct' : 'is-wrong' }}
                        @endif">

                        <div class="quiz-question">

                            <span class="quiz-number">
                                {{ sprintf('%02d', $loop->iteration) }}
                            </span>

                            <p>{{ $exercise->question }}</p>

                        </div>

                        @if ($exercise->isMultipleChoice())

                            <div class="quiz-options">

                                @foreach ($exercise->options ?? [] as $i => $pilihan)

                                    <label class="quiz-option">

                                        <input type="radio"
                                               name="jawaban[{{ $exercise->id }}]"
                                               value="{{ $i }}"
                                               @checked((string) $dijawab === (string) $i)>

                                        <span>{{ $pilihan }}</span>

                                    </label>

                                @endforeach

                            </div>

                        @else

                            <input type="text"
                                   class="quiz-input"
                                   name="jawaban[{{ $exercise->id }}]"
                                   value="{{ $dijawab }}"
                                   placeholder="Tulis jawabanmu"
                                   maxlength="255">

                        @endif

                        @if ($periksa)

                            <div class="quiz-feedback">

                                <strong>
                                    {{ $periksa['tepat']
                                        ? '正解 · Jawaban benar'
                                        : '不正解 · Jawaban belum tepat' }}
                                </strong>

                                @unless ($periksa['tepat'])
                                    <span>
                                        Kunci: {{ $periksa['kunci'] }}
                                    </span>
                                @endunless

                                @if ($periksa['penjelasan'])
                                    <p>{{ $periksa['penjelasan'] }}</p>
                                @endif

                            </div>

                        @endif

                    </article>

                @endforeach

                <div class="quiz-actions">

                    <button type="submit" class="btn-primary">
                        Periksa Jawaban
                    </button>

                    @if ($hasil)
                        <a href="{{ route('materi.chapter', [
                                'course' => $course,
                                'book' => $book,
                                'chapter' => $chapter,
                           ]) }}#latihan"
                           class="quiz-reset">
                            Ulangi Latihan
                        </a>
                    @endif

                </div>

            </form>

        @endif

    </section>

    <!-- NAVIGASI ANTARBAB -->
    <nav class="lesson-nav">

        @if ($previousChapter)

            <a href="{{ route('materi.chapter', [
                    'course' => $course,
                    'book' => $book,
                    'chapter' => $previousChapter,
               ]) }}"
               class="lesson-nav-item">

                <span>← Bab Sebelumnya</span>

                <strong>
                    Bab {{ $previousChapter->chapter_number }} —
                    {{ $previousChapter->title }}
                </strong>

            </a>

        @else

            <span class="lesson-nav-item is-empty">
                <span>Bab Sebelumnya</span>
                <strong>Ini bab pertama</strong>
            </span>

        @endif

        @if ($nextChapter)

            <a href="{{ route('materi.chapter', [
                    'course' => $course,
                    'book' => $book,
                    'chapter' => $nextChapter,
               ]) }}"
               class="lesson-nav-item is-next">

                <span>Bab Berikutnya →</span>

                <strong>
                    Bab {{ $nextChapter->chapter_number }} —
                    {{ $nextChapter->title }}
                </strong>

            </a>

        @else

            <span class="lesson-nav-item is-next is-empty">
                <span>Bab Berikutnya</span>
                <strong>Segera hadir</strong>
            </span>

        @endif

    </nav>

    <div class="lesson-bottom">

        <a href="{{ route('materi.book', [
                'course' => $course,
                'book' => $book,
           ]) }}"
           class="btn-primary">
            ← Kembali ke Daftar Bab
        </a>

    </div>

</div>

@endsection
