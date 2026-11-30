@extends('layouts.app')

@section('title', 'Kata Sandi Baru | SHIRUBE')

@section('content')

<div class="admin-login-page">

    <div class="admin-login-card">

        <img src="{{ asset('images/shirube-ikon.png') }}"
             alt="Lambang SHIRUBE"
             class="auth-logo">

        <span class="admin-eyebrow">SHIRUBE</span>

        <h1>Kata Sandi Baru</h1>

        <p>
            Buat kata sandi baru untuk akunmu. Minimal 8 karakter
            dan berisi huruf serta angka.
        </p>

        @if ($errors->any())
            <div class="admin-form-error">
                <ul>
                    @foreach ($errors->all() as $galat)
                        <li>{{ $galat }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('sandi.simpan') }}" method="POST">

            @csrf

            <input type="hidden" name="token" value="{{ $token }}">

            <div class="admin-form-group">
                <label for="email">Email</label>

                <input type="email"
                       id="email"
                       name="email"
                       value="{{ old('email', $email) }}"
                       autocomplete="email"
                       required>
            </div>

            <div class="admin-form-group">
                <label for="password">Kata Sandi Baru</label>

                <input type="password"
                       id="password"
                       name="password"
                       placeholder="Minimal 8 karakter"
                       autocomplete="new-password"
                       required
                       autofocus>
            </div>

            <div class="admin-form-group">
                <label for="password_confirmation">
                    Ulangi Kata Sandi Baru
                </label>

                <input type="password"
                       id="password_confirmation"
                       name="password_confirmation"
                       autocomplete="new-password"
                       required>
            </div>

            <button type="submit" class="btn btn-primary auth-tombol">
                Simpan Kata Sandi
            </button>

        </form>

        <a href="{{ route('login') }}" class="back-link">
            ← Kembali ke Masuk
        </a>

    </div>

</div>

@endsection
