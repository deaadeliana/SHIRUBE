@extends('layouts.admin')

@section('title', 'Kelola Kanji | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">SHIRUBE · KELOLA KANJI</span>

            <h1>Kelola Kanji</h1>

            <p>
                Tambah, edit, dan hapus kanji beserta contohnya.
            </p>
        </div>

        <a href="{{ route('admin.kanji.create', ['level' => $level]) }}"
           class="admin-crud-button">
            + Tambah Kanji
        </a>
    </div>

    @if (session('success'))
        <div class="admin-success">{{ session('success') }}</div>
    @endif

    <!-- Pilihan tingkat -->
    <div class="level-tabs">

        @foreach ($levels as $kode => $label)
            <a href="{{ route('admin.kanji.index', ['level' => $kode]) }}"
               class="level-tab {{ $kode === $level ? 'is-active' : '' }}">
                {{ $label }}
                <span>{{ $jumlahPerLevel[$kode] ?? 0 }} kanji</span>
            </a>
        @endforeach

    </div>

    <div class="admin-crud-panel">

        <div class="admin-crud-panel-heading">

            <h2>Daftar Kanji {{ strtoupper($level) }}</h2>

            <x-cari target="#tabel-kanji tbody tr"
                    kosong="#kanji-kosong"
                    label="kanji"
                    placeholder="Cari kanji, arti, atau tema…" />

        </div>

        <div class="admin-table-wrap">
            <table class="admin-data-table" id="tabel-kanji">
                <thead>
                    <tr>
                        <th>Kanji</th>
                        <th>Kunyomi</th>
                        <th>Onyomi</th>
                        <th>Arti</th>
                        <th>Tema</th>
                        <th>Contoh</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($kanjis as $kanji)
                        <tr data-cari-teks="{{ Str::lower(
                                $kanji->character . ' '
                                . $kanji->kunyomi . ' '
                                . $kanji->onyomi . ' '
                                . $kanji->meaning . ' '
                                . $kanji->category . ' '
                                . $kanji->example . ' '
                                . $kanji->example_reading
                            ) }}">

                            <td class="admin-japanese">
                                {{ $kanji->character }}
                            </td>

                            <td>{{ $kanji->kunyomi ?: '—' }}</td>
                            <td>{{ $kanji->onyomi ?: '—' }}</td>
                            <td>{{ $kanji->meaning }}</td>

                            <td class="admin-sel-samar">
                                {{ $kanji->category ?: '—' }}
                            </td>

                            <td>{{ $kanji->example ?: '—' }}</td>

                            <td>
                                <div class="admin-actions">
                                    <a href="{{ route('admin.kanji.edit', $kanji) }}"
                                       class="admin-edit">
                                        Edit
                                    </a>

                                    <form action="{{ route('admin.kanji.destroy', $kanji) }}"
                                          method="POST"
                                          onsubmit="return confirm('Hapus kanji {{ $kanji->character }}?')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="admin-delete">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">Belum ada data kanji.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="cari-kosong" id="kanji-kosong" hidden>
            Tidak ada kanji yang cocok dengan pencarianmu.
        </p>

    </div>

</div>

@endsection
