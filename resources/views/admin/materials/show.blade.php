@extends('layouts.admin')

@section('title', 'Detail Bab | SHIRUBE')

@section('content')

@php
    // Rute pengelolaan untuk tiap jenis materi
    $rute = [
        'vocabulary' => 'admin.lessons.vocabularies.index',
        'grammar' => 'admin.lessons.grammar-points.index',
        'practice' => 'admin.lessons.exercises.index',
    ];

    $jumlahKolom = [
        'vocabulary' => 'vocabularies_count',
        'grammar' => 'grammar_points_count',
        'practice' => 'exercises_count',
    ];
@endphp

<div class="admin-crud-page">

    <a href="{{ route('admin.materials.books.show', $chapter->book) }}"
       class="admin-back-link">
        ← Kembali ke {{ $chapter->book->title }}
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">
                SHIRUBE · {{ Str::upper($chapter->book->course->name) }}
            </span>

            <h1>
                Bab {{ $chapter->chapter_number }}
                — {{ $chapter->title }}
            </h1>

            <p>{{ $chapter->book->title }}</p>
        </div>

        <div class="admin-actions">

            <a href="{{ route('admin.materials.chapters.edit', $chapter->id) }}"
               class="admin-edit">
                Ubah Bab
            </a>

            <form action="{{ route('admin.materials.status', $chapter->id) }}"
                  method="POST">

                @csrf
                @method('PATCH')

                <button type="submit" class="admin-crud-button">
                    {{ $chapter->is_available
                        ? 'Sembunyikan Bab'
                        : 'Buka Bab' }}
                </button>

            </form>

            <form action="{{ route('admin.materials.chapters.destroy', $chapter->id) }}"
                  method="POST"
                  onsubmit="return confirm('Hapus bab ini beserta seluruh materinya?')">
                @csrf
                @method('DELETE')

                <button type="submit" class="admin-delete">Hapus Bab</button>
            </form>

        </div>
    </div>

    @if (session('success'))
        <div class="admin-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="admin-crud-panel">

        <h2>Ringkasan Materi</h2>

        <div class="admin-material-stats">

            <div class="admin-material-stat">
                <strong>{{ $jumlahMateri }}</strong>
                <span>Materi</span>
            </div>

            <div class="admin-material-stat">
                <strong>{{ $jumlahKosakata }}</strong>
                <span>Kosakata</span>
            </div>

            <div class="admin-material-stat">
                <strong>{{ $jumlahBunpou }}</strong>
                <span>Pola Bunpou</span>
            </div>

            <div class="admin-material-stat">
                <strong>{{ $jumlahLatihan }}</strong>
                <span>Soal Latihan</span>
            </div>

        </div>

        <p class="admin-material-note">
            Status bab:
            <strong>
                {{ $chapter->is_available
                    ? 'Tersedia untuk pengunjung'
                    : 'Belum tersedia untuk pengunjung' }}
            </strong>

            @if ($chapter->is_available)
                —
                <a href="{{ route('materi.chapter', [
                        'course' => $chapter->book->course,
                        'book' => $chapter->book,
                        'chapter' => $chapter,
                   ]) }}"
                   target="_blank"
                   rel="noopener">
                    lihat halaman publik
                </a>
            @endif
        </p>

    </div>

    <div class="admin-crud-panel">

        <div class="admin-crud-panel-heading">
            <h2>Materi dalam Bab Ini</h2>
            <span>{{ $lessons->count() }} materi</span>
        </div>

        @forelse ($lessons as $lesson)

            @php
                $kolom = $jumlahKolom[$lesson->type] ?? null;
                $jumlah = $kolom ? $lesson->{$kolom} : 0;
            @endphp

            <div class="admin-lesson-row">

                <div>
                    <strong>{{ $lesson->title }}</strong>

                    <small>
                        {{ $lesson->typeLabel() }} ·
                        {{ $jumlah }} data ·
                        {{ $lesson->is_published
                            ? 'tampil'
                            : 'disembunyikan' }}
                    </small>
                </div>

                <div class="admin-actions">

                    @if (isset($rute[$lesson->type]))

                        <a href="{{ route($rute[$lesson->type], $lesson) }}"
                           class="admin-crud-button">
                            Kelola Isi
                        </a>

                    @endif

                    <button type="button"
                            class="admin-edit"
                            data-ubah-materi="{{ $lesson->id }}">
                        Ubah
                    </button>

                    <form action="{{ route('admin.materials.lessons.destroy', $lesson) }}"
                          method="POST"
                          onsubmit="return confirm('Hapus materi {{ $lesson->title }} beserta {{ $jumlah }} datanya?')">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="admin-delete">Hapus</button>
                    </form>

                </div>

            </div>

            <!-- Formulir ubah, disembunyikan sampai tombol ditekan -->
            <form action="{{ route('admin.materials.lessons.update', $lesson) }}"
                  method="POST"
                  class="admin-grammar-form materi-ubah"
                  id="ubah-materi-{{ $lesson->id }}"
                  hidden>

                @csrf
                @method('PUT')

                <div class="admin-form-group">
                    <label for="judul-{{ $lesson->id }}">Judul Materi *</label>

                    <input type="text"
                           id="judul-{{ $lesson->id }}"
                           name="title"
                           value="{{ $lesson->title }}"
                           maxlength="255"
                           required>
                </div>

                <div class="admin-form-group">
                    <label for="isi-{{ $lesson->id }}">Pengantar</label>

                    <textarea id="isi-{{ $lesson->id }}"
                              name="content"
                              rows="3"
                              maxlength="5000"
                              placeholder="Kalimat pembuka sebelum daftar isinya.">{{ $lesson->content }}</textarea>
                </div>

                <div class="admin-form-group">
                    <label for="urut-{{ $lesson->id }}">Urutan *</label>

                    <input type="number"
                           id="urut-{{ $lesson->id }}"
                           name="sort_order"
                           min="0"
                           max="999"
                           value="{{ $lesson->sort_order }}"
                           required>
                </div>

                <div class="admin-form-group">
                    <label class="admin-centang">
                        <input type="hidden" name="is_published" value="0">

                        <input type="checkbox"
                               name="is_published"
                               value="1"
                               @checked($lesson->is_published)>

                        Tampilkan materi ini di halaman bab
                    </label>
                </div>

                <div class="admin-form-actions">
                    <button type="submit" class="admin-crud-button">
                        Simpan Perubahan
                    </button>

                    <button type="button"
                            class="admin-cancel-button"
                            data-batal-materi="{{ $lesson->id }}">
                        Batal
                    </button>
                </div>

            </form>

        @empty

            <p class="admin-material-note">
                Bab ini belum memiliki materi.
                Tambahkan materi melalui tombol di bawah.
            </p>

        @endforelse

    </div>

    @if ($jenisBelumAda->isNotEmpty())

        <div class="admin-crud-panel">

            <div class="admin-crud-panel-heading">
                <h2>Tambah Materi Baru</h2>
                <span>{{ $jenisBelumAda->count() }} jenis tersedia</span>
            </div>

            <div class="admin-material-links">

                @foreach ($jenisBelumAda as $type => $label)

                    <form action="{{ route(
                            'admin.materials.lessons.store',
                            $chapter->id
                          ) }}"
                          method="POST">

                        @csrf

                        <input type="hidden"
                               name="type"
                               value="{{ $type }}">

                        <button type="submit"
                                class="admin-crud-button">
                            + Buat Materi {{ $label }}
                        </button>

                    </form>

                @endforeach

            </div>

        </div>

    @endif

</div>

<script>
    // Membuka dan menutup formulir ubah materi
    (function () {
        function alihkan(id, tampil) {
            const form = document.getElementById('ubah-materi-' + id);

            if (form) {
                form.hidden = !tampil;

                if (tampil) form.scrollIntoView({ block: 'nearest' });
            }
        }

        document.querySelectorAll('[data-ubah-materi]').forEach(function (el) {
            el.addEventListener('click', function () {
                alihkan(el.dataset.ubahMateri, true);
            });
        });

        document.querySelectorAll('[data-batal-materi]').forEach(function (el) {
            el.addEventListener('click', function () {
                alihkan(el.dataset.batalMateri, false);
            });
        });
    })();
</script>

@endsection
