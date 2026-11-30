@extends('layouts.admin')

@section('title', 'Kelola Tata Bahasa | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ route('admin.materials.show', $lesson->chapter) }}"
       class="admin-back-link">
        ← Kembali ke Bab {{ $lesson->chapter->chapter_number }}
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">
                SHIRUBE · KELOLA MATERI
            </span>

            <h1>Kelola Tata Bahasa</h1>

            <p>
                {{ $lesson->title }} —
                kelola pola kalimat dan contoh penggunaannya.
            </p>
        </div>

        <a href="{{ route('admin.lessons.grammar-points.create', $lesson) }}"
           class="admin-crud-button">
            + Tambah Bunpou
        </a>
    </div>

    @if (session('success'))
        <div class="admin-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="admin-crud-panel">

        <div class="admin-crud-panel-heading">
            <h2>Daftar Pola Tata Bahasa</h2>
            <span>{{ $grammarPoints->count() }} pola</span>
        </div>

        @forelse ($grammarPoints as $pola)

            <article class="admin-grammar-item">

                <div class="admin-grammar-top">
                    <span class="admin-grammar-number">
                        POLA {{ sprintf('%02d', $loop->iteration) }}
                    </span>

                    <div class="admin-actions">

                        <a href="{{ route(
                            'admin.lessons.grammar-points.edit',
                            [$lesson, $pola]
                        ) }}"
                           class="admin-edit">
                            Edit
                        </a>

                        <form action="{{ route(
                                'admin.lessons.grammar-points.destroy',
                                [$lesson, $pola]
                            ) }}"
                              method="POST"
                              onsubmit="return confirm('Yakin ingin menghapus pola tata bahasa ini?')">

                            @csrf
                            @method('DELETE')

                            <button type="submit"
                                    class="admin-delete">
                                Hapus
                            </button>
                        </form>

                    </div>
                </div>

                <h3>{{ $pola->pattern }}</h3>

                <p>{{ $pola->explanation }}</p>

                @if ($pola->example_japanese)

                    <div class="admin-grammar-example">
                        <strong>
                            {{ $pola->example_japanese }}
                        </strong>

                        @if ($pola->example_romaji)
                            <span>{{ $pola->example_romaji }}</span>
                        @endif

                        @if ($pola->example_meaning)
                            <p>{{ $pola->example_meaning }}</p>
                        @endif
                    </div>

                @endif

            </article>

        @empty

            <p>
                Belum ada pola tata bahasa.
                Tambahkan pola pertama melalui tombol
                Tambah Bunpou.
            </p>

        @endforelse

    </div>

</div>

@endsection
