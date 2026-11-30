@extends('layouts.admin')

@php
    $editing = $kanji->exists;
@endphp

@section('title', 'Form Kanji | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ route('admin.kanji.index', ['level' => $kanji->level]) }}"
       class="admin-back-link">
        ← Kembali ke Daftar Kanji
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">SHIRUBE · KELOLA KANJI</span>

            <h1>{{ $editing ? 'Edit Kanji' : 'Tambah Kanji' }}</h1>

            <p>Lengkapi cara baca, arti, dan contoh katanya.</p>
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
                ? route('admin.kanji.update', $kanji)
                : route('admin.kanji.store') }}"
              method="POST">

            @csrf

            @if ($editing)
                @method('PUT')
            @endif

            <div class="admin-form-group">
                <label for="character">Kanji *</label>

                <input type="text"
                       id="character"
                       name="character"
                       value="{{ old('character', $kanji->character) }}"
                       placeholder="Contoh: 日"
                       maxlength="8"
                       required>
            </div>

            <div class="admin-form-group">
                <label for="kunyomi">Kunyomi (hiragana)</label>

                <input type="text"
                       id="kunyomi"
                       name="kunyomi"
                       value="{{ old('kunyomi', $kanji->kunyomi) }}"
                       placeholder="Contoh: ひ">
            </div>

            <div class="admin-form-group">
                <label for="onyomi">Onyomi (katakana)</label>

                <input type="text"
                       id="onyomi"
                       name="onyomi"
                       value="{{ old('onyomi', $kanji->onyomi) }}"
                       placeholder="Contoh: ニチ">
            </div>

            <div class="admin-form-group">
                <label for="meaning">Arti *</label>

                <input type="text"
                       id="meaning"
                       name="meaning"
                       value="{{ old('meaning', $kanji->meaning) }}"
                       placeholder="Contoh: Hari; matahari"
                       required>
            </div>

            <div class="admin-form-group">
                <label for="level">Tingkat JLPT *</label>

                <select id="level" name="level" required>
                    @foreach (\App\Models\Kanji::LEVELS as $kode => $label)
                        <option value="{{ $kode }}"
                                @selected(old('level', $kanji->level) === $kode)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="admin-form-group">
                <label for="example">Contoh Kata</label>

                <input type="text"
                       id="example"
                       name="example"
                       value="{{ old('example', $kanji->example) }}"
                       placeholder="Contoh: 日本">
            </div>

            <div class="admin-form-group">
                <label for="example_reading">Cara Baca Contoh</label>

                <input type="text"
                       id="example_reading"
                       name="example_reading"
                       value="{{ old('example_reading', $kanji->example_reading) }}"
                       placeholder="Contoh: にほん">
            </div>

            <div class="admin-form-group">
                <label for="example_meaning">Arti Contoh</label>

                <input type="text"
                       id="example_meaning"
                       name="example_meaning"
                       value="{{ old('example_meaning', $kanji->example_meaning) }}"
                       placeholder="Contoh: Jepang">
            </div>

            <div class="admin-form-group">
                <label for="sort_order">Urutan Tampilan *</label>

                <input type="number"
                       id="sort_order"
                       name="sort_order"
                       min="0"
                       max="9999"
                       value="{{ old('sort_order', $kanji->sort_order ?? 0) }}"
                       required>
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-crud-button">
                    {{ $editing ? 'Simpan Perubahan' : 'Tambah Kanji' }}
                </button>

                <a href="{{ route('admin.kanji.index', ['level' => $kanji->level]) }}"
                   class="admin-cancel-button">
                    Batal
                </a>
            </div>

        </form>

    </div>

</div>

@endsection
