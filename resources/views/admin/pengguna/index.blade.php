@extends('layouts.admin')

@section('title', 'Pengguna | SHIRUBE')

@section('content')

<div class="admin-crud-page">

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">SHIRUBE · PEMANTAUAN</span>

            <h1>Pengguna</h1>

            <p>
                Siapa saja yang belajar di SHIRUBE dan
                sejauh mana progres mereka.
            </p>
        </div>

        <x-cari target="#tabel-pengguna tbody tr"
                kosong="#pengguna-kosong"
                label="pengguna"
                placeholder="Cari nama atau email…" />
    </div>

    <div class="prog-angka">
        @foreach ($ringkasan as $kotak)
            <div class="prog-angka-sel">
                <strong>{{ $kotak['angka'] }}</strong>
                <span>{{ $kotak['label'] }}</span>
            </div>
        @endforeach
    </div>

    <div class="admin-crud-panel" style="margin-top: 20px;">

        <div class="admin-crud-panel-heading">
            <h2>Daftar Pengguna</h2>
            <span>{{ $users->count() }} akun</span>
        </div>

        <div class="admin-table-wrap">
            <table class="admin-data-table" id="tabel-pengguna">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Bergabung</th>
                        <th>Bab tuntas</th>
                        <th>Latihan</th>
                        <th>Kuis</th>
                        <th>Aktivitas terakhir</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($users as $u)
                        <tr data-cari-teks="{{ Str::lower($u->name . ' ' . $u->email) }}">

                            <td>
                                <strong>{{ $u->name }}</strong>

                                @if ($u->is_admin)
                                    <span class="profil-lencana">Admin</span>
                                @endif

                                <small class="admin-sel-samar"
                                       style="display: block;">
                                    {{ $u->email }}
                                </small>
                            </td>

                            <td>{{ $u->created_at?->translatedFormat('j M Y') }}</td>

                            <td>
                                <strong>{{ $u->bab_tuntas }}</strong>
                                <span class="admin-sel-samar">
                                    / {{ $totalBab }}
                                </span>
                            </td>

                            <td>{{ $u->practice_attempts_count }}x</td>
                            <td>{{ $u->quiz_attempts_count }}x</td>

                            <td class="admin-sel-samar">
                                {{ $u->aktivitas_terakhir
                                    ? $u->aktivitas_terakhir->diffForHumans()
                                    : 'Belum pernah' }}
                            </td>

                            <td>
                                <a href="{{ route('admin.pengguna.show', $u) }}"
                                   class="admin-edit">
                                    Lihat progres
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">Belum ada pengguna terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="cari-kosong" id="pengguna-kosong" hidden>
            Tidak ada pengguna yang cocok dengan pencarianmu.
        </p>

    </div>

</div>

@endsection
