@extends('layouts.admin')

@section('title', $course->name . ' | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ route('admin.materials.index') }}" class="admin-back-link">
        ← Kembali ke Daftar Jalur
    </a>

    <div class="admin-crud-heading">

        <div>
            <span class="admin-eyebrow">SHIRUBE · JALUR</span>

            <h1>{{ $course->name }}</h1>

            <p>
                {{ $course->description ?: 'Belum ada keterangan jalur.' }}
            </p>
        </div>

        <a href="{{ route('admin.materials.books.create', $course) }}"
           class="admin-crud-button">
            + Buku Baru
        </a>

    </div>

    @if (session('success'))
        <div class="admin-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="admin-form-error">{{ $errors->first() }}</div>
    @endif

    @if ($course->adalahJlpt())

        <div class="admin-petunjuk">

            <div>
                <strong>Jalur JLPT tidak memakai buku dan bab</strong>

                <p>
                    Halaman {{ $course->name }} di sisi pengguna
                    adalah daftar persiapan: isinya diambil otomatis
                    dari kanji, kosakata, pola kalimat Minna, serta
                    bahan Dokkai dan Choukai. Jadi tidak perlu
                    membuat buku di sini.
                </p>
            </div>

            <a href="{{ route('materi.course', $course) }}"
               class="admin-crud-button"
               target="_blank"
               rel="noopener">
                Lihat Halamannya ↗
            </a>

        </div>

    @endif

    <div class="admin-crud-panel">

        <div class="admin-crud-panel-heading">
            <h2>Buku dalam Jalur Ini</h2>
            <span>{{ $books->count() }} buku</span>
        </div>

        @forelse ($books as $book)

            <article class="pustaka-adm {{ $book->is_available ? 'is-tayang' : '' }}">

                <div class="pustaka-adm-isi">

                    <div class="pustaka-adm-atas">
                        <span class="pustaka-kategori">
                            Urutan {{ $book->volume }}
                        </span>

                        <span class="lapor-lencana">
                            {{ $book->is_available
                                ? 'Terbuka'
                                : 'Belum dibuka' }}
                        </span>
                    </div>

                    <h3>{{ $book->title }}</h3>

                    @if ($book->description)
                        <p class="pustaka-ringkas">{{ $book->description }}</p>
                    @endif

                    <small>
                        /{{ $book->slug }} ·
                        {{ $book->chapters_count }} bab
                        ({{ $book->bab_terbuka_count }} terbuka)
                    </small>

                </div>

                <div class="admin-actions">

                    <a href="{{ route('admin.materials.books.show', $book) }}"
                       class="admin-edit">
                        Kelola Bab
                    </a>

                    <a href="{{ route('admin.materials.books.edit', $book) }}"
                       class="admin-edit">
                        Ubah
                    </a>

                    <form action="{{ route('admin.materials.books.destroy', $book) }}"
                          method="POST"
                          onsubmit="return confirm('Hapus buku {{ $book->title }} beserta {{ $book->chapters_count }} babnya?')">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="admin-delete">Hapus</button>
                    </form>

                </div>

            </article>

        @empty

            <p class="hint">
                Belum ada buku pada jalur ini.
            </p>

        @endforelse

    </div>

</div>

@endsection
