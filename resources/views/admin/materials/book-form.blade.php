@extends('layouts.admin')

@php
    $editing = $book->exists;
@endphp

@section('title', 'Form Buku | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ $editing
            ? route('admin.materials.books.show', $book)
            : route('admin.materials.courses.show', $course) }}"
       class="admin-back-link">
        ← Kembali
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">
                SHIRUBE · {{ Str::upper($course->name) }}
            </span>

            <h1>{{ $editing ? 'Ubah Buku' : 'Buku Baru' }}</h1>

            <p>
                Pada jalur JLPT, satu "buku" berarti satu bagian
                ujian seperti Bunpou atau Choukai.
            </p>
        </div>
    </div>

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
                ? route('admin.materials.books.update', $book)
                : route('admin.materials.books.store', $course) }}"
              method="POST">

            @csrf

            @if ($editing)
                @method('PUT')
            @endif

            <div class="admin-form-group">
                <label for="title">Judul Buku *</label>

                <input type="text"
                       id="title"
                       name="title"
                       value="{{ old('title', $book->title) }}"
                       placeholder="Contoh: Bunpou — Tata Bahasa"
                       required>
            </div>

            <div class="admin-form-group">
                <label for="slug">Slug *</label>

                <input type="text"
                       id="slug"
                       name="slug"
                       value="{{ old('slug', $book->slug) }}"
                       placeholder="Contoh: bunpou"
                       required>

                <small class="admin-form-hint">
                    Alamatnya menjadi
                    <strong>/materi/{{ $course->slug }}/{{ old('slug', $book->slug) ?: 'slug-ini' }}</strong>.
                </small>
            </div>

            <div class="admin-form-group">
                <label for="volume">Nomor Urut Buku *</label>

                <input type="number"
                       id="volume"
                       name="volume"
                       min="1"
                       max="255"
                       value="{{ old('volume', $book->volume ?? 1) }}"
                       required>

                <small class="admin-form-hint">
                    Harus berbeda dari buku lain pada jalur ini.
                </small>
            </div>

            <div class="admin-form-group">
                <label for="description">Keterangan</label>

                <textarea id="description"
                          name="description"
                          rows="3"
                          maxlength="1000">{{ old('description', $book->description) }}</textarea>
            </div>

            <div class="admin-form-group">
                <label for="sort_order">Urutan Tampilan *</label>

                <input type="number"
                       id="sort_order"
                       name="sort_order"
                       min="0"
                       max="9999"
                       value="{{ old('sort_order', $book->sort_order ?? 0) }}"
                       required>
            </div>

            <div class="admin-form-group">
                <label class="admin-centang">
                    <input type="hidden" name="is_available" value="0">

                    <input type="checkbox"
                           name="is_available"
                           value="1"
                           @checked(old('is_available', $book->is_available))>

                    Buka buku ini untuk pengunjung
                </label>
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-crud-button">
                    {{ $editing ? 'Simpan Perubahan' : 'Buat Buku' }}
                </button>

                <a href="{{ route('admin.materials.courses.show', $course) }}"
                   class="admin-cancel-button">
                    Batal
                </a>
            </div>

        </form>

    </div>

</div>

@endsection
