@extends('layouts.admin')

@php
    $editing = $grammarPoint->exists;
@endphp

@section('title', 'Form Tata Bahasa | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ route('admin.lessons.grammar-points.index', $lesson) }}"
       class="admin-back-link">
        ← Kembali ke Daftar Tata Bahasa
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">
                SHIRUBE · KELOLA TATA BAHASA
            </span>

            <h1>
                {{ $editing ? 'Edit Bunpou' : 'Tambah Bunpou' }}
            </h1>

            <p>
                {{ $lesson->title }} —
                lengkapi pola, penjelasan, dan contoh kalimat.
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

        <form
            action="{{ $editing
                ? route('admin.lessons.grammar-points.update', [$lesson, $grammarPoint])
                : route('admin.lessons.grammar-points.store', $lesson) }}"
            method="POST">

            @csrf

            @if ($editing)
                @method('PUT')
            @endif

            <div class="admin-form-group">
                <label for="pattern">
                    Pola Tata Bahasa *
                </label>

                <input type="text"
                       id="pattern"
                       name="pattern"
                       value="{{ old('pattern', $grammarPoint->pattern) }}"
                       placeholder="Contoh: A は B です。"
                       maxlength="255"
                       required>
            </div>

            <div class="admin-form-group">
                <label for="explanation">
                    Penjelasan *
                </label>

                <textarea id="explanation"
                          name="explanation"
                          rows="4"
                          placeholder="Jelaskan fungsi pola kalimat"
                          required>{{ old('explanation', $grammarPoint->explanation) }}</textarea>
            </div>

            <div class="admin-form-group">
                <label for="example_japanese">
                    Contoh Kalimat Jepang
                </label>

                <textarea id="example_japanese"
                          name="example_japanese"
                          rows="2"
                          placeholder="わたしは がくせいです。">{{ old('example_japanese', $grammarPoint->example_japanese) }}</textarea>
            </div>

            <div class="admin-form-group">
                <label for="example_romaji">
                    Romaji
                </label>

                <input type="text"
                       id="example_romaji"
                       name="example_romaji"
                       value="{{ old('example_romaji', $grammarPoint->example_romaji) }}"
                       placeholder="Watashi wa gakusei desu.">
            </div>

            <div class="admin-form-group">
                <label for="example_meaning">
                    Terjemahan Bahasa Indonesia
                </label>

                <textarea id="example_meaning"
                          name="example_meaning"
                          rows="2"
                          placeholder="Saya adalah pelajar.">{{ old('example_meaning', $grammarPoint->example_meaning) }}</textarea>
            </div>

            <div class="admin-form-group">
                <label for="sort_order">
                    Urutan Tampilan *
                </label>

                <input type="number"
                       id="sort_order"
                       name="sort_order"
                       min="0"
                       max="9999"
                       value="{{ old('sort_order', $grammarPoint->sort_order ?? 0) }}"
                       required>
            </div>

            <div class="admin-form-actions">

                <button type="submit"
                        class="admin-crud-button">
                    {{ $editing ? 'Simpan Perubahan' : 'Tambah Bunpou' }}
                </button>

                <a href="{{ route('admin.lessons.grammar-points.index', $lesson) }}"
                   class="admin-cancel-button">
                    Batal
                </a>

            </div>

        </form>

    </div>

</div>

@endsection
