@extends('layouts.admin')

@section('title', 'Progres ' . $user->name . ' | SHIRUBE')

@section('content')

@php
    $tuntas = $chapters->filter(
        fn ($c) => $ringkasan[$c->id]->nilai_terbaik >= $nilaiTuntas
    )->count();
@endphp

<div class="admin-crud-page">

    <a href="{{ route('admin.pengguna.index') }}" class="admin-back-link">
        ← Kembali ke daftar pengguna
    </a>

    <div class="admin-crud-heading">
        <div>
            <span class="admin-eyebrow">SHIRUBE · PROGRES PENGGUNA</span>

            <h1>{{ $user->name }}</h1>

            <p>
                {{ $user->email }} ·
                bergabung {{ $user->created_at?->translatedFormat('j F Y') }}
            </p>
        </div>
    </div>

    <div class="prog-angka">

        <div class="prog-angka-sel">
            <strong>{{ $tuntas }}</strong>
            <span>Bab tuntas</span>
            <small>dari {{ $totalBab }} bab tersedia</small>
        </div>

        <div class="prog-angka-sel">
            <strong>{{ $chapters->count() }}</strong>
            <span>Bab dikerjakan</span>
            <small>pernah dicoba</small>
        </div>

        <div class="prog-angka-sel">
            <strong>{{ $kuis->count() }}</strong>
            <span>Kuis terakhir</span>
            <small>10 terbaru ditampilkan</small>
        </div>

        <div class="prog-angka-sel">
            <strong>
                {{ $chapters->isEmpty()
                    ? '—'
                    : (int) round($chapters->avg(
                        fn ($c) => $ringkasan[$c->id]->nilai_terbaik
                    )) }}
            </strong>
            <span>Rata-rata bab</span>
            <small>dari nilai terbaik</small>
        </div>

    </div>

    <div class="admin-crud-panel" style="margin-top: 20px;">

        <div class="admin-crud-panel-heading">
            <h2>Nilai Tiap Bab</h2>
            <span>{{ $chapters->count() }} bab</span>
        </div>

        @if ($chapters->isEmpty())

            <p class="hint">Pengguna ini belum mengerjakan latihan bab.</p>

        @else

            <div class="admin-table-wrap">
                <table class="admin-data-table">
                    <thead>
                        <tr>
                            <th>Bab</th>
                            <th>Buku</th>
                            <th>Nilai terbaik</th>
                            <th>Percobaan</th>
                            <th>Terakhir</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($chapters as $c)
                            @php $r = $ringkasan[$c->id]; @endphp

                            <tr>
                                <td>
                                    <strong>Bab {{ $c->chapter_number }}</strong>
                                    <small class="admin-sel-samar"
                                           style="display: block;">
                                        {{ $c->title }}
                                    </small>
                                </td>

                                <td class="admin-sel-samar">
                                    {{ $c->book->title }}
                                </td>

                                <td>
                                    <span class="{{ $r->nilai_terbaik >= $nilaiTuntas
                                        ? 'nilai-baik' : 'nilai-kurang' }}">
                                        {{ $r->nilai_terbaik }}
                                    </span>
                                </td>

                                <td>{{ $r->jumlah_percobaan }}x</td>

                                <td class="admin-sel-samar">
                                    {{ \Illuminate\Support\Carbon::parse($r->terakhir)
                                        ->translatedFormat('j M Y') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        @endif

    </div>

    <div class="admin-crud-panel">

        <div class="admin-crud-panel-heading">
            <h2>Kuis Terakhir</h2>
            <span>{{ $kuis->count() }} catatan</span>
        </div>

        @if ($kuis->isEmpty())

            <p class="hint">Pengguna ini belum pernah mengerjakan kuis.</p>

        @else

            @foreach ($kuis as $k)
                <div class="admin-lesson-row">
                    <div>
                        <strong>
                            {{ $k->jenisLabel() }} · {{ $k->sumber }}
                        </strong>

                        <small>
                            {{ $k->arahLabel() }} ·
                            {{ $k->benar }}/{{ $k->total }} soal ·
                            rentetan {{ $k->rentetan }} ·
                            {{ $k->created_at->translatedFormat('j M Y') }}
                        </small>
                    </div>

                    <span class="{{ $k->nilai >= $nilaiTuntas
                        ? 'nilai-baik' : 'nilai-kurang' }}">
                        {{ $k->nilai }}
                    </span>
                </div>
            @endforeach

        @endif

    </div>

</div>

@endsection
