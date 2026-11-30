@extends('layouts.admin')

@php
    $editing = $item->exists;
    $choukai = $tipe === 'choukai';
@endphp

@section('title', 'Form ' . $label . ' | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ route('admin.bahan.index', $tipe) }}" class="admin-back-link">
        ← Kembali ke {{ $label }}
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">
                SHIRUBE · {{ Str::upper($tipe) }}
            </span>

            <h1>{{ $editing ? 'Kelola Bahan' : 'Tambah Bahan' }}</h1>

            <p>
                @if ($choukai)
                    Unggah rekaman, lalu tambahkan pertanyaannya.
                    Maksimal {{ $maksAudioMb }} MB per rekaman.
                @else
                    Tulis teks bacaannya, lalu tambahkan
                    pertanyaannya di bawah.
                @endif
            </p>
        </div>
    </div>

    @if (session('success'))
        <div class="admin-success">{{ session('success') }}</div>
    @endif

    <div class="admin-crud-panel admin-grammar-form">

        @if ($errors->getBag('default')->any())
            <div class="admin-form-error">
                <strong>Periksa kembali data:</strong>
                <ul>
                    @foreach ($errors->getBag('default')->all() as $galat)
                        <li>{{ $galat }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ $editing
                ? route('admin.bahan.update', [$tipe, $item])
                : route('admin.bahan.store', $tipe) }}"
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
                       value="{{ old('title', $item->title) }}"
                       placeholder="{{ $choukai
                           ? 'Contoh: Percakapan di Stasiun'
                           : 'Contoh: Jadwal Kegiatan Akhir Pekan' }}"
                       required>
            </div>

            <div class="admin-form-group">
                <label for="level">Tingkat JLPT *</label>

                <select id="level" name="level" required>
                    @foreach (\App\Models\ComprehensionItem::LEVELS as $kode => $lv)
                        <option value="{{ $kode }}"
                                @selected(old('level', $item->level) === $kode)>
                            {{ $lv }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if ($choukai)

                <div class="admin-form-group">
                    <label for="audio">
                        Rekaman {{ $editing && $item->audio_path ? '' : '*' }}
                    </label>

                    <input type="file"
                           id="audio"
                           name="audio"
                           accept=".mp3,.m4a,.wav,.ogg"
                           @unless ($editing && $item->audio_path) required @endunless>

                    <small class="admin-form-hint">
                        @if ($item->audio_path)
                            Rekaman sekarang:
                            <strong>{{ $item->audio_name }}</strong>.
                            Biarkan kosong kalau tidak diganti.
                        @else
                            MP3, M4A, WAV, atau OGG.
                        @endif
                    </small>
                </div>

                @if ($item->audio_path && $item->is_published)
                    <div class="admin-form-group">
                        <label>Dengarkan</label>

                        <audio controls
                               preload="none"
                               src="{{ route('kuis.audio', $item) }}"
                               style="width: 100%;"></audio>
                    </div>
                @endif

            @endif

            <div class="admin-form-group">
                <label for="body">
                    {{ $choukai ? 'Catatan Pengantar' : 'Teks Bacaan' }}
                    {{ $choukai ? '' : '*' }}
                </label>

                <textarea id="body"
                          name="body"
                          rows="{{ $choukai ? 3 : 8 }}"
                          maxlength="5000"
                          placeholder="{{ $choukai
                              ? 'Keterangan singkat sebelum rekaman diputar.'
                              : 'Tempel teks bacaannya di sini.' }}"
                          @unless ($choukai) required @endunless>{{ old('body', $item->body) }}</textarea>
            </div>

            <div class="admin-form-group">
                <label for="transcript">
                    {{ $choukai ? 'Naskah Rekaman' : 'Terjemahan atau Catatan' }}
                </label>

                <textarea id="transcript"
                          name="transcript"
                          rows="5"
                          maxlength="5000"
                          placeholder="Hanya ditampilkan saat peninjauan jawaban.">{{ old('transcript', $item->transcript) }}</textarea>

                <small class="admin-form-hint">
                    Tidak dikirim ke halaman kuis, jadi aman dari
                    pengintipan jawaban.
                </small>
            </div>

            <div class="admin-form-group">
                <label for="sort_order">Urutan Tampilan *</label>

                <input type="number"
                       id="sort_order"
                       name="sort_order"
                       min="0"
                       max="9999"
                       value="{{ old('sort_order', $item->sort_order ?? 0) }}"
                       required>
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-crud-button">
                    {{ $editing ? 'Simpan Perubahan' : 'Simpan dan Tambah Soal' }}
                </button>

                <a href="{{ route('admin.bahan.index', $tipe) }}"
                   class="admin-cancel-button">
                    Batal
                </a>
            </div>

        </form>

    </div>

    @if ($editing)

        <div class="admin-crud-panel">

            <div class="admin-crud-panel-heading">
                <h2>Soal</h2>
                <span>{{ $item->questions->count() }} soal</span>
            </div>

            @forelse ($item->questions as $nomor => $soal)

                <article class="pustaka-adm">

                    <div class="pustaka-adm-isi">

                        <h3>{{ $nomor + 1 }}. {{ $soal->question }}</h3>

                        <ol class="bahan-pilihan">
                            @foreach ($soal->options as $i => $pilihan)
                                <li class="{{ $i === $soal->answer_index
                                        ? 'is-kunci' : '' }}">
                                    {{ $pilihan }}
                                    @if ($i === $soal->answer_index)
                                        <span>kunci</span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>

                        @if ($soal->explanation)
                            <small>{{ $soal->explanation }}</small>
                        @endif

                    </div>

                    <div class="admin-actions">
                        <form action="{{ route('admin.bahan.soal.destroy', [
                                  $tipe, $item, $soal,
                              ]) }}"
                              method="POST"
                              onsubmit="return confirm('Hapus soal ini?')">
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="admin-delete">
                                Hapus
                            </button>
                        </form>
                    </div>

                </article>

            @empty

                <p class="hint">
                    Belum ada soal. Bahan baru bisa dipakai di kuis
                    setelah punya minimal satu soal.
                </p>

            @endforelse

        </div>

        <div class="admin-crud-panel admin-grammar-form">

            <div class="admin-crud-panel-heading">
                <h2>Tambah Soal</h2>
            </div>

            @if ($errors->soal->any())
                <div class="admin-form-error">
                    <ul>
                        @foreach ($errors->soal->all() as $galat)
                            <li>{{ $galat }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.bahan.soal.store', [$tipe, $item]) }}"
                  method="POST">

                @csrf

                <div class="admin-form-group">
                    <label for="question">Pertanyaan *</label>

                    <textarea id="question"
                              name="question"
                              rows="2"
                              maxlength="1000"
                              required>{{ old('question') }}</textarea>
                </div>

                <div class="admin-form-group">
                    <label>Pilihan Jawaban *</label>

                    <p class="admin-form-hint" style="margin: 0 0 10px;">
                        Isi minimal dua pilihan, lalu tandai yang benar.
                    </p>

                    @for ($i = 0; $i < 4; $i++)
                        <label class="bahan-pilihan-baris">

                            <input type="radio"
                                   name="answer_index"
                                   value="{{ $i }}"
                                   @checked((int) old('answer_index', 0) === $i)>

                            <input type="text"
                                   name="pilihan[{{ $i }}]"
                                   value="{{ old('pilihan.' . $i) }}"
                                   maxlength="255"
                                   placeholder="Pilihan {{ $i + 1 }}"
                                   @if ($i < 2) required @endif>

                        </label>
                    @endfor
                </div>

                <div class="admin-form-group">
                    <label for="explanation">Penjelasan</label>

                    <input type="text"
                           id="explanation"
                           name="explanation"
                           value="{{ old('explanation') }}"
                           maxlength="1000"
                           placeholder="Ditampilkan setelah dijawab.">
                </div>

                <div class="admin-form-actions">
                    <button type="submit" class="admin-crud-button">
                        Tambah Soal
                    </button>
                </div>

            </form>

        </div>

    @endif

</div>

@endsection
