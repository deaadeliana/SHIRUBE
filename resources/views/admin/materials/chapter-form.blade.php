@extends('layouts.admin')

@php
    $editing = $chapter->exists;
@endphp

@section('title', 'Form Bab | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ $editing
            ? route('admin.materials.show', $chapter->id)
            : route('admin.materials.books.show', $book) }}"
       class="admin-back-link">
        ← Kembali
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">
                SHIRUBE · {{ Str::upper($book->title) }}
            </span>

            <h1>{{ $editing ? 'Ubah Bab' : 'Bab Baru' }}</h1>

            <p>
                Bab adalah tempat kosakata, tata bahasa, dan
                latihan disimpan.
            </p>
        </div>
    </div>

    @if (in_array($book->slug, ['dokkai', 'choukai'], true))

        <div class="admin-petunjuk">

            <div>
                <strong>Catatan</strong>

                <p>
                    Bab di sini hanya untuk materi bacaan biasa.
                    {{ $book->slug === 'choukai'
                        ? 'Unggahan rekaman'
                        : 'Teks beserta soal pemahaman' }}
                    ada di halaman <strong>Bahan Soal</strong>.
                </p>
            </div>

            <a href="{{ route('admin.bahan.index', $book->slug) }}"
               class="admin-crud-button">
                Buka Bahan Soal →
            </a>

        </div>

    @endif

    <div class="admin-crud-panel admin-grammar-form">

        @if ($errors->any())
            <div class="admin-form-error">
                <strong>Periksa kembali data:</strong>
                <ul>
                    @foreach ($errors->all() as $galat)
                        <li>{{ $galat }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ $editing
                ? route('admin.materials.chapters.update', $chapter->id)
                : route('admin.materials.chapters.store', $book) }}"
              method="POST">

            @csrf

            @if ($editing)
                @method('PUT')
            @endif

            <div class="admin-form-group">
                <label for="chapter_number">Nomor Bab *</label>

                <input type="number"
                       id="chapter_number"
                       name="chapter_number"
                       min="1"
                       max="999"
                       value="{{ old('chapter_number', $chapter->chapter_number ?? 1) }}"
                       required>

                <small class="admin-form-hint">
                    Harus berbeda dari bab lain pada buku ini.
                </small>
            </div>

            <div class="admin-form-group">
                <label for="title">Judul Bab *</label>

                <input type="text"
                       id="title"
                       name="title"
                       value="{{ old('title', $chapter->title) }}"
                       placeholder="Contoh: Perkenalan Diri"
                       required>
            </div>

            <div class="admin-form-group">
                <label for="slug">Slug *</label>

                <input type="text"
                       id="slug"
                       name="slug"
                       value="{{ old('slug', $chapter->slug) }}"
                       placeholder="Contoh: bab-1"
                       required>

                <small class="admin-form-hint">
                    Alamatnya menjadi
                    <strong>/materi/{{ $book->course->slug }}/{{ $book->slug }}/{{ old('slug', $chapter->slug) ?: 'slug-ini' }}</strong>.
                </small>
            </div>

            <div class="admin-form-group">
                <label for="description">Keterangan</label>

                <textarea id="description"
                          name="description"
                          rows="3"
                          maxlength="1000"
                          placeholder="Apa yang dipelajari pada bab ini.">{{ old('description', $chapter->description) }}</textarea>
            </div>

            <div class="admin-form-group">
                <label for="sort_order">Urutan Tampilan *</label>

                <input type="number"
                       id="sort_order"
                       name="sort_order"
                       min="0"
                       max="9999"
                       value="{{ old('sort_order', $chapter->sort_order ?? 0) }}"
                       required>
            </div>

            <div class="admin-form-group">
                <label class="admin-centang">
                    <input type="hidden" name="is_available" value="0">

                    <input type="checkbox"
                           name="is_available"
                           value="1"
                           @checked(old('is_available', $chapter->is_available))>

                    Buka bab ini untuk pengunjung
                </label>

                <small class="admin-form-hint">
                    Biarkan tertutup dulu sampai materinya terisi.
                </small>
            </div>

            @unless ($editing)

                <div class="admin-form-group">
                    <label class="admin-centang">
                        <input type="hidden" name="siapkan_materi" value="0">

                        <input type="checkbox"
                               name="siapkan_materi"
                               value="1"
                               @checked(old('siapkan_materi', true))>

                        Siapkan sekalian wadah Kosakata, Tata Bahasa,
                        dan Latihan
                    </label>
                </div>

            @endunless

            <div class="admin-form-actions">
                <button type="submit" class="admin-crud-button">
                    {{ $editing ? 'Simpan Perubahan' : 'Buat Bab' }}
                </button>

                <a href="{{ route('admin.materials.books.show', $book) }}"
                   class="admin-cancel-button">
                    Batal
                </a>
            </div>

        </form>

    </div>

</div>

@endsection
