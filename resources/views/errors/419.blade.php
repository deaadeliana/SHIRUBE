@extends('layouts.app')

@section('title', 'Halaman Kedaluwarsa | SHIRUBE')

@section('content')

<div class="page">

    <div class="galat">

        <div class="galat-kode">419</div>

        <h1>Halamannya sudah kedaluwarsa</h1>

        <p>
            Formulir ini dibiarkan terbuka terlalu lama, jadi
            penanda keamanannya tidak berlaku lagi. Isiannya
            tidak terkirim dan tidak ada data yang hilang.
        </p>

        <p class="hint">
            Muat ulang halamannya, lalu isi sekali lagi.
        </p>

        <div class="hero-aksi">
            <button type="button"
                    class="btn btn-primary"
                    onclick="window.location.reload()">
                Muat Ulang Halaman
            </button>

            <a href="{{ url()->previous() }}" class="btn btn-ghost">
                Kembali
            </a>
        </div>

    </div>

</div>

@endsection
