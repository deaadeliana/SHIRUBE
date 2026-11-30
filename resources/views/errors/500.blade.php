@extends('layouts.app')

@section('title', 'Terjadi Kesalahan | SHIRUBE')

@section('content')

<div class="page">

    <div class="galat">

        <div class="galat-kode">500</div>

        <h1>Ada yang bermasalah di sisi kami</h1>

        <p>
            Permintaanmu tidak dapat diselesaikan. Coba muat ulang
            sebentar lagi. Kalau terus berulang, catat halaman apa
            yang sedang kamu buka saat ini.
        </p>

        <div class="hero-aksi">
            <button type="button"
                    class="btn btn-primary"
                    onclick="window.location.reload()">
                Coba Lagi
            </button>

            <a href="{{ route('beranda') }}" class="btn btn-ghost">
                Ke Beranda
            </a>
        </div>

    </div>

</div>

@endsection
