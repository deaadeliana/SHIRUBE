@extends('layouts.admin')

@section('title', 'Kelola Soal Latihan | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ route('admin.materials.show', $lesson->chapter) }}"
       class="admin-back-link">
        ← Kembali ke Bab {{ $lesson->chapter->chapter_number }}
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">
                SHIRUBE · KELOLA LATIHAN
            </span>

            <h1>Kelola Soal Latihan</h1>

            <p>
                {{ $lesson->title }} —
                susun soal pilihan ganda dan isian singkat.
            </p>
        </div>

        <a href="{{ route('admin.lessons.exercises.create', $lesson) }}"
           class="admin-crud-button">
            + Tambah Soal
        </a>
    </div>

    @if (session('success'))
        <div class="admin-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="admin-crud-panel">

        <div class="admin-crud-panel-heading">
            <h2>Daftar Soal</h2>
            <span>{{ $exercises->count() }} soal</span>
        </div>

        @forelse ($exercises as $soal)

            <article class="admin-grammar-item">

                <div class="admin-grammar-top">
                    <span class="admin-grammar-number">
                        SOAL {{ sprintf('%02d', $loop->iteration) }} ·
                        {{ $soal->isMultipleChoice()
                            ? 'PILIHAN GANDA'
                            : 'ISIAN SINGKAT' }}
                    </span>

                    <div class="admin-actions">

                        <a href="{{ route(
                            'admin.lessons.exercises.edit',
                            [$lesson, $soal]
                        ) }}"
                           class="admin-edit">
                            Edit
                        </a>

                        <form action="{{ route(
                                'admin.lessons.exercises.destroy',
                                [$lesson, $soal]
                            ) }}"
                              method="POST"
                              onsubmit="return confirm('Yakin ingin menghapus soal ini?')">

                            @csrf
                            @method('DELETE')

                            <button type="submit"
                                    class="admin-delete">
                                Hapus
                            </button>
                        </form>

                    </div>
                </div>

                <h3>{{ $soal->question }}</h3>

                @if ($soal->isMultipleChoice())

                    <ol class="admin-option-list">
                        @foreach ($soal->options ?? [] as $i => $pilihan)
                            <li class="{{ $i === $soal->answer_index
                                ? 'is-answer'
                                : '' }}">
                                {{ $pilihan }}
                            </li>
                        @endforeach
                    </ol>

                @else

                    <div class="admin-grammar-example">
                        <strong>Kunci: {{ $soal->answer_text }}</strong>
                    </div>

                @endif

                @if ($soal->explanation)
                    <p>{{ $soal->explanation }}</p>
                @endif

            </article>

        @empty

            <p>
                Belum ada soal latihan.
                Tambahkan soal pertama melalui tombol Tambah Soal.
            </p>

        @endforelse

    </div>

</div>

@endsection
