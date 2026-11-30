@extends('layouts.admin')

@section('title', 'Kelola Kosakata | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <a href="{{ route('admin.materials.show', $lesson->chapter) }}"
       class="admin-back-link">
        ← Kembali ke Bab {{ $lesson->chapter->chapter_number }}
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">
                SHIRUBE · KELOLA MATERI
            </span>

            <h1>Kelola Kosakata</h1>

            <p>
                {{ $lesson->title }} —
                tambah, edit, dan hapus kosakata.
            </p>
        </div>

        <a href="{{ route('admin.lessons.vocabularies.create', $lesson) }}"
           class="admin-crud-button">
            + Tambah Kosakata
        </a>
    </div>

    @if (session('success'))
        <div class="admin-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="admin-crud-panel">

        <div class="admin-crud-panel-heading">
            <h2>Daftar Kosakata</h2>
            <span>{{ $vocabularies->count() }} kata</span>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-data-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Bahasa Jepang</th>
                        <th>Romaji</th>
                        <th>Arti</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($vocabularies as $kata)
                        <tr>
                            <td>{{ $loop->iteration }}</td>

                            <td class="admin-japanese">
                                {{ $kata->japanese }}
                            </td>

                            <td>{{ $kata->romaji ?: '—' }}</td>

                            <td>{{ $kata->meaning }}</td>

                            <td>
                                <div class="admin-actions">
                                    <a href="{{ route(
                                        'admin.lessons.vocabularies.edit',
                                        [$lesson, $kata]
                                    ) }}"
                                       class="admin-edit">
                                        Edit
                                    </a>

                                    <form
                                        action="{{ route(
                                            'admin.lessons.vocabularies.destroy',
                                            [$lesson, $kata]
                                        ) }}"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus kosakata ini?')">

                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="admin-delete">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                Belum ada data kosakata.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>

</div>

@endsection
