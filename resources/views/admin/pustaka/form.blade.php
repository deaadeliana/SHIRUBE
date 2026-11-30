@extends('layouts.admin')

@php
    $editing = $book->exists;
@endphp

@section('title', 'Form Perpustakaan | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ route('admin.pustaka.index') }}" class="admin-back-link">
        ← Kembali ke Perpustakaan
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">SHIRUBE · PERPUSTAKAAN</span>

            <h1>{{ $editing ? 'Edit Buku' : 'Unggah Buku' }}</h1>

            <p>
                Buku dalam bentuk PDF atau EPUB, paling besar
                {{ $maksBerkasMb }} MB per berkas.
            </p>
        </div>
    </div>

    <div class="admin-crud-panel admin-grammar-form">

        @if ($errors->any())
            <div class="admin-form-error">
                <strong>Periksa kembali data:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ $editing
                ? route('admin.pustaka.update', $book)
                : route('admin.pustaka.store') }}"
              method="POST"
              enctype="multipart/form-data">

            @csrf

            @if ($editing)
                @method('PUT')
            @endif

            <div class="admin-form-group">
                <label for="title">Judul *</label>

                <input type="text"
                       id="title"
                       name="title"
                       value="{{ old('title', $book->title) }}"
                       placeholder="Contoh: Ringkasan Tata Bahasa N5"
                       required>
            </div>

            <div class="admin-form-group">
                <label for="author">Penulis atau Sumber</label>

                <input type="text"
                       id="author"
                       name="author"
                       value="{{ old('author', $book->author) }}"
                       placeholder="Contoh: Tim SHIRUBE">
            </div>

            <div class="admin-form-group">
                <label for="category">Kelompok *</label>

                <select id="category" name="category" required>
                    @foreach (\App\Models\LibraryBook::KATEGORI as $kode => $label)
                        <option value="{{ $kode }}"
                                @selected(old('category', $book->category) === $kode)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="admin-form-group">
                <label for="level">Tingkat JLPT</label>

                <select id="level" name="level">
                    <option value="">— Tanpa tingkat —</option>

                    @foreach (\App\Models\LibraryBook::LEVELS as $kode => $label)
                        <option value="{{ $kode }}"
                                @selected(old('level', $book->level) === $kode)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="admin-form-group">
                <label for="description">Keterangan Singkat</label>

                <textarea id="description"
                          name="description"
                          rows="3"
                          maxlength="2000"
                          placeholder="Isi, cakupan bab, atau cara memakainya.">{{ old('description', $book->description) }}</textarea>
            </div>

            <div class="admin-form-group">
                <label for="berkas">
                    Berkas Buku {{ $editing ? '' : '*' }}
                </label>

                <input type="file"
                       id="berkas"
                       name="berkas"
                       accept=".pdf,.epub"
                       @unless ($editing) required @endunless>

                <small class="admin-form-hint">
                    @if ($editing)
                        Berkas sekarang:
                        <strong>{{ $book->file_name }}</strong>
                        ({{ $book->ukuran() }}). Biarkan kosong
                        kalau tidak ingin diganti.
                    @else
                        PDF atau EPUB.
                    @endif
                </small>
            </div>

            <div class="admin-form-group">
                <label for="sampul">Sampul (opsional)</label>

                <input type="file"
                       id="sampul"
                       name="sampul"
                       accept="image/*">

                <small class="admin-form-hint">
                    Gambar maksimal 4 MB. Tanpa sampul, kartunya
                    memakai lambang huruf.
                </small>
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
                    <input type="hidden" name="is_published" value="0">

                    <input type="checkbox"
                           name="is_published"
                           value="1"
                           @checked(old('is_published', $book->is_published))>

                    Tayangkan di perpustakaan pengguna
                </label>
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-crud-button">
                    {{ $editing ? 'Simpan Perubahan' : 'Unggah' }}
                </button>

                <a href="{{ route('admin.pustaka.index') }}"
                   class="admin-cancel-button">
                    Batal
                </a>
            </div>

        </form>

    </div>

</div>

@endsection
