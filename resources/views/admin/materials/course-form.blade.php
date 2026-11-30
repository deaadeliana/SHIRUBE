@extends('layouts.admin')

@php
    $editing = $course->exists;
@endphp

@section('title', 'Form Jalur | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ $editing
            ? route('admin.materials.courses.show', $course)
            : route('admin.materials.index') }}"
       class="admin-back-link">
        ← Kembali
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">SHIRUBE · JALUR</span>

            <h1>{{ $editing ? 'Ubah Jalur' : 'Jalur Baru' }}</h1>

            <p>
                Jalur adalah lapisan paling luar, misalnya
                "Minna no Nihongo" atau "JLPT N5".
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
                ? route('admin.materials.courses.update', $course)
                : route('admin.materials.courses.store') }}"
              method="POST">

            @csrf

            @if ($editing)
                @method('PUT')
            @endif

            <div class="admin-form-group">
                <label for="name">Nama Jalur *</label>

                <input type="text"
                       id="name"
                       name="name"
                       value="{{ old('name', $course->name) }}"
                       placeholder="Contoh: JLPT N5"
                       required>
            </div>

            <div class="admin-form-group">
                <label for="slug">Slug *</label>

                <input type="text"
                       id="slug"
                       name="slug"
                       value="{{ old('slug', $course->slug) }}"
                       placeholder="Contoh: jlpt-n5"
                       required>

                <small class="admin-form-hint">
                    Dipakai di alamat halaman:
                    <strong>/materi/{{ old('slug', $course->slug) ?: 'slug-ini' }}</strong>.
                    Huruf kecil, angka, dan tanda hubung saja.
                </small>
            </div>

            <div class="admin-form-group">
                <label for="description">Keterangan</label>

                <textarea id="description"
                          name="description"
                          rows="3"
                          maxlength="1000"
                          placeholder="Satu kalimat tentang jalur ini.">{{ old('description', $course->description) }}</textarea>
            </div>

            <div class="admin-form-group">
                <label for="category">Bentuk Jalur *</label>

                <select id="category" name="category" required>
                    <option value="book"
                            @selected(old('category', $course->category) === 'book')>
                        Berbasis buku dan bab
                    </option>

                    <option value="level"
                            @selected(old('category', $course->category) === 'level')>
                        Daftar topik sederhana
                    </option>
                </select>

                <small class="admin-form-hint">
                    Pilih "berbasis buku" supaya jalur ini bisa
                    diisi buku, bab, dan materi.
                </small>
            </div>

            <div class="admin-form-group">
                <label for="sort_order">Urutan Tampilan *</label>

                <input type="number"
                       id="sort_order"
                       name="sort_order"
                       min="0"
                       max="9999"
                       value="{{ old('sort_order', $course->sort_order ?? 0) }}"
                       required>
            </div>

            <div class="admin-form-group">
                <label class="admin-centang">
                    <input type="hidden" name="is_available" value="0">

                    <input type="checkbox"
                           name="is_available"
                           value="1"
                           @checked(old('is_available', $course->is_available))>

                    Buka jalur ini untuk pengunjung
                </label>
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-crud-button">
                    {{ $editing ? 'Simpan Perubahan' : 'Buat Jalur' }}
                </button>

                <a href="{{ route('admin.materials.index') }}"
                   class="admin-cancel-button">
                    Batal
                </a>
            </div>

        </form>

    </div>

</div>

@endsection
