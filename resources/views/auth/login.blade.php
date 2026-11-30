@extends('layouts.app')

@section('title', 'Masuk | SHIRUBE')

@section('content')

@php
    $peranAktif = old('peran', $peran ?? 'pengguna');
@endphp

<div class="admin-login-page">

    <div class="admin-login-card" id="kartu-masuk">

        <img src="{{ asset('images/shirube-ikon.png') }}"
             alt="Lambang SHIRUBE"
             class="auth-logo">

        <span class="admin-eyebrow">SHIRUBE</span>

        <h1 id="judul-masuk">Masuk ke Akunmu</h1>

        <p id="teks-masuk">
            Masuk untuk menyimpan nilai latihan
            dan memantau progres belajarmu.
        </p>

        @if (session('status'))
            <div class="admin-success">{{ session('status') }}</div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST">

            @csrf

            <!-- Pilihan peran -->
            <div class="peran-pilih" id="peran-pilih">

                <label class="peran-opsi">
                    <input type="radio" name="peran" value="pengguna"
                           @checked($peranAktif === 'pengguna')>
                    <span>Pengguna</span>
                </label>

                <label class="peran-opsi">
                    <input type="radio" name="peran" value="admin"
                           @checked($peranAktif === 'admin')>
                    <span>Administrator</span>
                </label>

            </div>

            <div class="admin-form-group">
                <label for="email">Email</label>

                <input type="email"
                       id="email"
                       name="email"
                       value="{{ old('email') }}"
                       placeholder="nama@email.com"
                       autocomplete="username"
                       required
                       autofocus>
            </div>

            <div class="admin-form-group">
                <label for="password">Kata Sandi</label>

                <input type="password"
                       id="password"
                       name="password"
                       placeholder="Masukkan kata sandi"
                       autocomplete="current-password"
                       required>
            </div>

            <div class="auth-baris-bawah">

                <label class="auth-remember">
                    <input type="checkbox" name="ingat" value="1">
                    <span>Ingat saya di perangkat ini</span>
                </label>

                <a href="{{ route('sandi.minta') }}" class="auth-lupa">
                    Lupa kata sandi?
                </a>

            </div>

            @if ($errors->any())
                <div class="admin-form-error">
                    {{ $errors->first() }}
                </div>
            @endif

            <button type="submit" class="admin-submit" id="tombol-masuk">
                Masuk
            </button>

        </form>

        <p class="auth-switch" id="ajakan-daftar">
            Belum punya akun?
            <a href="{{ route('register') }}">Daftar di sini</a>
        </p>

        <a href="{{ route('beranda') }}" class="admin-back-link">
            ← Kembali ke Beranda
        </a>

    </div>

</div>

<script>
    // Mengganti judul dan ajakan sesuai peran yang dipilih,
    // supaya jelas pintu mana yang sedang dipakai.
    (function () {
        const kartu = document.getElementById('kartu-masuk');
        const judul = document.getElementById('judul-masuk');
        const teks = document.getElementById('teks-masuk');
        const tombol = document.getElementById('tombol-masuk');
        const daftar = document.getElementById('ajakan-daftar');

        const salinan = {
            pengguna: {
                judul: 'Masuk ke Akunmu',
                teks: 'Masuk untuk menyimpan nilai latihan '
                    + 'dan memantau progres belajarmu.',
                tombol: 'Masuk',
            },
            admin: {
                judul: 'Masuk sebagai Administrator',
                teks: 'Pintu ini hanya menerima akun pengelola '
                    + 'materi. Akun pembelajar akan ditolak.',
                tombol: 'Masuk ke Panel Admin',
            },
        };

        function perbarui() {
            const dipilih = document.querySelector(
                'input[name="peran"]:checked'
            );

            const peran = dipilih ? dipilih.value : 'pengguna';
            const isi = salinan[peran];

            judul.textContent = isi.judul;
            teks.textContent = isi.teks;
            tombol.textContent = isi.tombol;

            // Pendaftaran hanya untuk pembelajar
            daftar.hidden = peran === 'admin';

            kartu.classList.toggle('is-admin', peran === 'admin');
        }

        document.getElementById('peran-pilih')
            .addEventListener('change', perbarui);

        perbarui();
    })();
</script>

@endsection
