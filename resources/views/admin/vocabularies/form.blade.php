@extends('layouts.admin')

@php
    $editing = $vocabulary->exists;
@endphp

@section('title', 'Form Kosakata | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ route('admin.lessons.vocabularies.index', $lesson) }}"
       class="admin-back-link">
        ← Kembali ke Daftar Kosakata
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">
                SHIRUBE · KELOLA KOSAKATA
            </span>

            <h1>
                {{ $editing ? 'Edit Kosakata' : 'Tambah Kosakata' }}
            </h1>

            <p>
                {{ $lesson->title }} —
                lengkapi informasi kosakata berikut.
            </p>
        </div>
    </div>

    <div class="admin-crud-panel">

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

        <form
            action="{{ $editing
                ? route('admin.lessons.vocabularies.update', [$lesson, $vocabulary])
                : route('admin.lessons.vocabularies.store', $lesson) }}"
            method="POST">

            @csrf

            @if ($editing)
                @method('PUT')
            @endif

            <div class="admin-form-group">
                <label for="japanese">
                    Bahasa Jepang *
                </label>

                <input
                    type="text"
                    id="japanese"
                    name="japanese"
                    value="{{ old('japanese', $vocabulary->japanese) }}"
                    placeholder="Contoh: がくせい"
                    maxlength="255"
                    required>
            </div>

            <div class="admin-form-group">
                <label for="reading">
                    Cara Baca (Kana)
                </label>

                <input
                    type="text"
                    id="reading"
                    name="reading"
                    value="{{ old('reading', $vocabulary->reading) }}"
                    placeholder="Contoh: がくせい"
                    maxlength="255">
            </div>

            <div class="admin-form-group">
                <label for="romaji">Romaji</label>

                <input
                    type="text"
                    id="romaji"
                    name="romaji"
                    value="{{ old('romaji', $vocabulary->romaji) }}"
                    placeholder="Contoh: gakusei"
                    maxlength="255">
            </div>

            <div class="admin-form-group">
                <label for="meaning">Arti *</label>

                <input
                    type="text"
                    id="meaning"
                    name="meaning"
                    value="{{ old('meaning', $vocabulary->meaning) }}"
                    placeholder="Contoh: Pelajar"
                    required>
            </div>

            <div class="admin-form-group">
                <label for="sort_order">
                    Urutan Tampilan *
                </label>

                <input
                    type="number"
                    id="sort_order"
                    name="sort_order"
                    min="0"
                    max="9999"
                    value="{{ old('sort_order', $vocabulary->sort_order ?? 0) }}"
                    required>
            </div>

            <div class="admin-form-actions">
                <button type="submit"
                        class="admin-crud-button">
                    {{ $editing ? 'Simpan Perubahan' : 'Tambah Kosakata' }}
                </button>

                <a href="{{ route('admin.lessons.vocabularies.index', $lesson) }}"
                   class="admin-cancel-button">
                    Batal
                </a>
            </div>

        </form>

    </div>

</div>

@endsection
