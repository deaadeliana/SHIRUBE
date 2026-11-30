@extends('layouts.admin')

@section('title', 'Kelola Pembelajaran | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ route('admin.dashboard') }}" class="admin-back-link">
        ← Kembali ke Dashboard
    </a>

    <div class="admin-crud-heading">

        <div>
            <span class="admin-eyebrow">
                SHIRUBE · MANAJEMEN PEMBELAJARAN
            </span>

            <h1>Kelola Pembelajaran</h1>

            <p>
                Semua materi tersusun berlapis:
                <strong>jalur → buku → bab → isi materi</strong>.
                Mulai dengan memilih jalurnya.
            </p>
        </div>

        <a href="{{ route('admin.materials.courses.create') }}"
           class="admin-crud-button">
            + Jalur Baru
        </a>

    </div>

    @if (session('success'))
        <div class="admin-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="admin-form-error">{{ $errors->first() }}</div>
    @endif

    <div class="admin-crud-panel">

        <div class="admin-crud-panel-heading">

            <h2>Jalur Pembelajaran</h2>

            @if ($courses->isNotEmpty())
                <x-cari target=".jalur-baris"
                        kosong="#jalur-kosong"
                        label="jalur"
                        placeholder="Cari nama jalur…" />
            @endif

        </div>

        <p class="hint cari-kosong" id="jalur-kosong" hidden>
            Tidak ada jalur yang cocok dengan pencarianmu.
        </p>

        @forelse ($courses as $course)

            <article class="pustaka-adm jalur-baris
                        {{ $course->is_available ? 'is-tayang' : '' }}"
                     data-cari-teks="{{ Str::lower(
                         $course->name . ' ' . $course->slug
                     ) }}">

                <div class="pustaka-adm-isi">

                    <div class="pustaka-adm-atas">

                        <span class="pustaka-kategori">
                            {{ $course->isBookBased()
                                ? 'Berbasis buku'
                                : 'Daftar topik' }}
                        </span>

                        <span class="lapor-lencana">
                            {{ $course->is_available
                                ? 'Terbuka untuk pengunjung'
                                : 'Belum dibuka' }}
                        </span>

                    </div>

                    <h3>{{ $course->name }}</h3>

                    @if ($course->description)
                        <p class="pustaka-ringkas">{{ $course->description }}</p>
                    @endif

                    <small>
                        /{{ $course->slug }} ·
                        {{ $course->books_count }} buku ·
                        {{ $jumlahBab[$course->id] ?? 0 }} bab ·
                        urutan {{ $course->sort_order }}
                    </small>

                </div>

                <div class="admin-actions">

                    <a href="{{ route('admin.materials.courses.show', $course) }}"
                       class="admin-edit">
                        Kelola Isi
                    </a>

                    <a href="{{ route('admin.materials.courses.edit', $course) }}"
                       class="admin-edit">
                        Ubah
                    </a>

                    <form action="{{ route('admin.materials.courses.destroy', $course) }}"
                          method="POST"
                          onsubmit="return confirm('Hapus jalur {{ $course->name }} beserta {{ $course->books_count }} buku dan {{ $jumlahBab[$course->id] ?? 0 }} babnya? Tindakan ini tidak bisa dibatalkan.')">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="admin-delete">Hapus</button>
                    </form>

                </div>

            </article>

        @empty

            <p class="hint">
                Belum ada jalur pembelajaran. Mulai dengan menekan
                <strong>Jalur Baru</strong>.
            </p>

        @endforelse

    </div>

</div>

@endsection
