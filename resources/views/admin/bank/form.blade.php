@extends('layouts.admin')

@php
    $editing = $item->exists;
@endphp

@section('title', 'Form Soal JLPT | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ route('admin.bank.index', [
            'level' => $item->level,
            'bagian' => $item->bagian,
       ]) }}"
       class="admin-back-link">
        ← Kembali ke Bank Soal
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">SHIRUBE · BANK SOAL</span>

            <h1>{{ $editing ? 'Ubah Soal' : 'Soal Baru' }}</h1>

            <p>
                Tulis seperti soal ujian: satu kalimat dengan
                bagian kosong, lalu pilihan jawabannya.
            </p>
        </div>
    </div>

    @if (session('success'))
        <div class="admin-success">{{ session('success') }}</div>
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
                ? route('admin.bank.update', $item)
                : route('admin.bank.store') }}"
              method="POST">

            @csrf

            @if ($editing)
                @method('PUT')
            @endif

            <div class="admin-form-group">
                <label for="level">Tingkat *</label>

                <select id="level" name="level" required>
                    @foreach (\App\Models\JlptQuestion::LEVELS as $kode => $nama)
                        <option value="{{ $kode }}"
                                @selected(old('level', $item->level) === $kode)>
                            {{ $nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="admin-form-group">
                <label for="bagian">Bagian *</label>

                <select id="bagian" name="bagian" required>
                    @foreach (\App\Models\JlptQuestion::BAGIAN as $kode => $nama)
                        <option value="{{ $kode }}"
                                @selected(old('bagian', $item->bagian) === $kode)>
                            {{ $nama }}
                        </option>
                    @endforeach
                </select>

                <small class="admin-form-hint">
                    Dokkai dan Choukai tidak ada di sini karena
                    butuh bacaan atau rekaman — keduanya dikelola
                    di <strong>Bahan Soal</strong>.
                </small>
            </div>

            <div class="admin-form-group">
                <label for="instruksi">Instruksi</label>

                <input type="text"
                       id="instruksi"
                       name="instruksi"
                       value="{{ old('instruksi', $item->instruksi) }}"
                       maxlength="255"
                       placeholder="Contoh: Pilih kata yang tepat untuk mengisi ＿.">
            </div>

            <div class="admin-form-group">
                <label for="question">Soal *</label>

                <textarea id="question"
                          name="question"
                          rows="3"
                          maxlength="1000"
                          placeholder="Contoh: わたしは まいあさ コーヒー ＿ のみます。"
                          required>{{ old('question', $item->question) }}</textarea>
            </div>

            <div class="admin-form-group">
                <label>Pilihan Jawaban *</label>

                <p class="admin-form-hint" style="margin: 0 0 10px;">
                    Isi minimal dua pilihan, lalu tandai yang benar.
                </p>

                @php
                    $pilihanLama = old('pilihan', $item->options ?? []);
                    $kunciLama = (int) old('answer_index', $item->answer_index ?? 0);
                @endphp

                @for ($i = 0; $i < 4; $i++)
                    <label class="bahan-pilihan-baris">

                        <input type="radio"
                               name="answer_index"
                               value="{{ $i }}"
                               @checked($kunciLama === $i)>

                        <input type="text"
                               name="pilihan[{{ $i }}]"
                               value="{{ $pilihanLama[$i] ?? '' }}"
                               maxlength="255"
                               placeholder="Pilihan {{ $i + 1 }}"
                               @if ($i < 2) required @endif>

                    </label>
                @endfor
            </div>

            <div class="admin-form-group">
                <label for="explanation">Penjelasan</label>

                <textarea id="explanation"
                          name="explanation"
                          rows="2"
                          maxlength="1000"
                          placeholder="Ditampilkan setelah dijawab.">{{ old('explanation', $item->explanation) }}</textarea>
            </div>

            <div class="admin-form-group">
                <label for="sort_order">Urutan *</label>

                <input type="number"
                       id="sort_order"
                       name="sort_order"
                       min="0"
                       max="9999"
                       value="{{ old('sort_order', $item->sort_order ?? 0) }}"
                       required>
            </div>

            <div class="admin-form-group">
                <label class="admin-centang">
                    <input type="hidden" name="is_published" value="0">

                    <input type="checkbox"
                           name="is_published"
                           value="1"
                           @checked(old('is_published', $item->is_published ?? true))>

                    Pakai soal ini di kuis
                </label>
            </div>

            <div class="admin-form-actions">

                <button type="submit" class="admin-crud-button">
                    {{ $editing ? 'Simpan Perubahan' : 'Simpan' }}
                </button>

                @unless ($editing)
                    <button type="submit"
                            name="lagi"
                            value="1"
                            class="admin-edit">
                        Simpan dan Tambah Lagi
                    </button>
                @endunless

                <a href="{{ route('admin.bank.index', [
                        'level' => $item->level,
                        'bagian' => $item->bagian,
                   ]) }}"
                   class="admin-cancel-button">
                    Batal
                </a>

            </div>

        </form>

    </div>

</div>

@endsection
