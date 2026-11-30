@extends('layouts.app')

@section('title', 'Akses Ditolak | SHIRUBE')

@section('content')

<div class="page">

    <div class="galat">

        <div class="galat-kode">403</div>

        <h1>Halaman ini bukan untuk akunmu</h1>

        <p>
            Bagian ini hanya dapat dibuka oleh administrator.
            Kalau kamu memang pengelola materi, masuk lebih dulu
            lewat pintu administrator.
        </p>

        <div class="hero-aksi">
            <a href="{{ route('login', ['peran' => 'admin']) }}"
               class="btn btn-primary">
                Masuk sebagai Administrator
            </a>

            <a href="{{ route('beranda') }}" class="btn btn-ghost">
                Ke Beranda
            </a>
        </div>

    </div>

</div>

@endsection
