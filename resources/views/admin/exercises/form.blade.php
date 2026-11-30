@extends('layouts.admin')

@php
    $editing = $exercise->exists;
    $type = old('type', $exercise->type ?? 'multiple_choice');
    $pilihanLama = old('options', $exercise->options ?? []);
    $kunci = old('answer_index', $exercise->answer_index);
@endphp

@section('title', 'Form Soal Latihan | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ route('admin.lessons.exercises.index', $lesson) }}"
       class="admin-back-link">
        ← Kembali ke Daftar Soal
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">
                SHIRUBE · KELOLA LATIHAN
            </span>

            <h1>{{ $editing ? 'Edit Soal' : 'Tambah Soal' }}</h1>

            <p>
                {{ $lesson->title }} —
                tulis soal beserta kunci jawabannya.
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
                ? route('admin.lessons.exercises.update', [$lesson, $exercise])
                : route('admin.lessons.exercises.store', $lesson) }}"
            method="POST">

            @csrf

            @if ($editing)
                @method('PUT')
            @endif

            <div class="admin-form-group">
                <label for="type">Jenis Soal *</label>

                <select id="type" name="type" required>
                    <option value="multiple_choice"
                        @selected($type === 'multiple_choice')>
                        Pilihan Ganda
                    </option>

                    <option value="short_answer"
                        @selected($type === 'short_answer')>
                        Isian Singkat
                    </option>
                </select>
            </div>

            <div class="admin-form-group">
                <label for="question">Pertanyaan *</label>

                <textarea id="question"
                          name="question"
                          rows="3"
                          placeholder="Contoh: Partikel apa yang menandai topik kalimat?"
                          required>{{ old('question', $exercise->question) }}</textarea>
            </div>

            <!-- Bagian pilihan ganda -->
            <div class="admin-form-group" data-bagian="multiple_choice">

                <label>Pilihan Jawaban *</label>

                <p class="admin-material-note">
                    Isi minimal dua pilihan, lalu tandai
                    satu pilihan sebagai kunci jawaban.
                </p>

                @for ($i = 0; $i < 4; $i++)

                    <div class="admin-option-row">

                        <input type="radio"
                               name="answer_index"
                               value="{{ $i }}"
                               title="Jadikan kunci jawaban"
                               @checked((string) $kunci === (string) $i)>

                        <input type="text"
                               name="options[{{ $i }}]"
                               value="{{ $pilihanLama[$i] ?? '' }}"
                               placeholder="Pilihan {{ $i + 1 }}"
                               maxlength="255">

                    </div>

                @endfor

            </div>

            <!-- Bagian isian singkat -->
            <div class="admin-form-group" data-bagian="short_answer">

                <label for="answer_text">Kunci Jawaban *</label>

                <input type="text"
                       id="answer_text"
                       name="answer_text"
                       value="{{ old('answer_text', $exercise->answer_text) }}"
                       placeholder="Contoh: わたしは がくせいです。"
                       maxlength="255">

                <p class="admin-material-note">
                    Perbedaan spasi, titik Jepang, dan huruf
                    besar/kecil tidak dianggap salah.
                </p>

            </div>

            <div class="admin-form-group">
                <label for="explanation">Pembahasan</label>

                <textarea id="explanation"
                          name="explanation"
                          rows="3"
                          placeholder="Penjelasan singkat yang muncul setelah jawaban diperiksa.">{{ old('explanation', $exercise->explanation) }}</textarea>
            </div>

            <div class="admin-form-group">
                <label for="sort_order">Urutan Tampilan *</label>

                <input type="number"
                       id="sort_order"
                       name="sort_order"
                       min="0"
                       max="9999"
                       value="{{ old('sort_order', $exercise->sort_order ?? 0) }}"
                       required>
            </div>

            <div class="admin-form-actions">

                <button type="submit" class="admin-crud-button">
                    {{ $editing ? 'Simpan Perubahan' : 'Tambah Soal' }}
                </button>

                <a href="{{ route('admin.lessons.exercises.index', $lesson) }}"
                   class="admin-cancel-button">
                    Batal
                </a>

            </div>

        </form>

    </div>

</div>

<script>
    // Menampilkan bagian formulir sesuai jenis soal yang dipilih
    (function () {
        const pilihanJenis = document.getElementById('type');
        const bagian = document.querySelectorAll('[data-bagian]');

        function perbarui() {
            bagian.forEach(function (elemen) {
                elemen.hidden =
                    elemen.dataset.bagian !== pilihanJenis.value;
            });
        }

        pilihanJenis.addEventListener('change', perbarui);
        perbarui();
    })();
</script>

@endsection
