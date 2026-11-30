@extends('layouts.app')

@section('title', 'Halaman Tidak Ditemukan | SHIRUBE')

@section('content')

<div class="page">

    <div class="galat">

        <div class="galat-kode">404</div>

        <h1>Halamannya tidak ada</h1>

        <p>
            Tautannya mungkin salah ketik, atau materinya memang
            belum dibuka. Bab yang masih dalam penyusunan juga
            menampilkan halaman ini.
        </p>

        <div class="hero-aksi">
            <a href="{{ route('materi') }}" class="btn btn-primary">
                Lihat Daftar Materi
            </a>

            <a href="{{ route('beranda') }}" class="btn btn-ghost">
                Ke Beranda
            </a>
        </div>

    </div>

</div>

@endsection
