@extends('layouts.app')

@section('title', 'Daftar | SHIRUBE')

@section('content')

<div class="admin-login-page">

    <div class="admin-login-card">

        <img src="{{ asset('images/shirube-ikon.png') }}"
             alt="Lambang SHIRUBE"
             class="auth-logo">

        <span class="admin-eyebrow">
            SHIRUBE · はじめまして
        </span>

        <h1>Buat Akun Baru</h1>

        <p>
            Dengan akun, nilai latihanmu tersimpan
            dan progres tiap bab dapat kamu pantau.
        </p>

        <form action="{{ route('register.submit') }}" method="POST">

            @csrf

            <div class="admin-form-group">
                <label for="name">Nama</label>

                <input type="text"
                       id="name"
                       name="name"
                       value="{{ old('name') }}"
                       placeholder="Nama panggilanmu"
                       maxlength="255"
                       autocomplete="name"
                       required
                       autofocus>
            </div>

            <div class="admin-form-group">
                <label for="email">Email</label>

                <input type="email"
                       id="email"
                       name="email"
                       value="{{ old('email') }}"
                       placeholder="nama@email.com"
                       autocomplete="username"
                       required>
            </div>

            <div class="admin-form-group">
                <label for="password">Kata Sandi</label>

                <input type="password"
                       id="password"
                       name="password"
                       placeholder="Minimal 8 karakter"
                       autocomplete="new-password"
                       required>

                <p class="admin-material-note">
                    Minimal 8 karakter, berisi huruf dan angka.
                </p>
            </div>

            <div class="admin-form-group">
                <label for="password_confirmation">
                    Ulangi Kata Sandi
                </label>

                <input type="password"
                       id="password_confirmation"
                       name="password_confirmation"
                       placeholder="Ketik ulang kata sandi"
                       autocomplete="new-password"
                       required>
            </div>

            @if ($errors->any())
                <div class="admin-form-error">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <button type="submit" class="admin-submit">
                Daftar
            </button>

        </form>

        <p class="auth-switch">
            Sudah punya akun?
            <a href="{{ route('login') }}">Masuk di sini</a>
        </p>

        <a href="{{ route('beranda') }}" class="admin-back-link">
            ← Kembali ke Beranda
        </a>

    </div>

</div>

@endsection
