@extends('layouts.admin')

@section('title', $book->title . ' | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ route('admin.materials.courses.show', $course) }}"
       class="admin-back-link">
        ← Kembali ke {{ $course->name }}
    </a>

    <div class="admin-crud-heading">

        <div>
            <span class="admin-eyebrow">
                SHIRUBE · {{ Str::upper($course->name) }}
            </span>

            <h1>{{ $book->title }}</h1>

            <p>
                {{ $book->description ?: 'Belum ada keterangan buku.' }}
            </p>
        </div>

        <a href="{{ route('admin.materials.chapters.create', $book) }}"
           class="admin-crud-button">
            + Bab Baru
        </a>

    </div>

    @if (session('success'))
        <div class="admin-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="admin-form-error">{{ $errors->first() }}</div>
    @endif

    @if (in_array($book->slug, ['dokkai', 'choukai'], true))

        <div class="admin-petunjuk">

            <div>
                <strong>
                    Mencari tempat unggah
                    {{ $book->slug === 'choukai' ? 'rekaman' : 'teks bacaan' }}?
                </strong>

                <p>
                    {{ $book->slug === 'choukai'
                        ? 'Rekaman audio beserta soal menyimaknya'
                        : 'Teks bacaan beserta soal pemahamannya' }}
                    dikelola di halaman <strong>Bahan Soal</strong>,
                    bukan di bab. Dari sana bahannya langsung dipakai
                    di Kuis.
                </p>
            </div>

            <a href="{{ route('admin.bahan.index', $book->slug) }}"
               class="admin-crud-button">
                Buka Bahan Soal →
            </a>

        </div>

    @endif

    <div class="admin-crud-panel">

        <div class="admin-crud-panel-heading">

            <h2>Daftar Bab</h2>

            @if ($chapters->isNotEmpty())
                <x-cari target=".admin-chapter-item"
                        kosong="#bab-adm-kosong"
                        label="bab"
                        placeholder="Cari nomor atau judul bab…" />
            @endif

        </div>

        <p class="hint cari-kosong" id="bab-adm-kosong" hidden>
            Tidak ada bab yang cocok dengan pencarianmu.
        </p>

        <div class="admin-chapter-grid">

            @forelse ($chapters as $chapter)

                <a href="{{ route('admin.materials.show', $chapter->id) }}"
                   class="admin-chapter-item"
                   data-cari-teks="{{ Str::lower(
                       'bab ' . $chapter->chapter_number . ' ' . $chapter->title
                   ) }}">

                    <strong>Bab {{ $chapter->chapter_number }}</strong>

                    <small>
                        {{ $chapter->title }}
                        · {{ $chapter->lessons_count }} materi
                    </small>

                    <span class="admin-chapter-status
                        {{ $chapter->is_available ? 'is-active' : '' }}">
                        {{ $chapter->is_available
                            ? 'Tersedia'
                            : 'Belum tersedia' }}
                    </span>

                </a>

            @empty

                <p class="hint">
                    Belum ada bab. Tekan <strong>Bab Baru</strong>
                    untuk membuat bab pertama.
                </p>

            @endforelse

        </div>

    </div>

</div>

@endsection
