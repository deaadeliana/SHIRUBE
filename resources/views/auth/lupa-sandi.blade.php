@extends('layouts.app')

@section('title', 'Lupa Kata Sandi | SHIRUBE')

@section('content')

<div class="admin-login-page">

    <div class="admin-login-card">

        <img src="{{ asset('images/shirube-ikon.png') }}"
             alt="Lambang SHIRUBE"
             class="auth-logo">

        <span class="admin-eyebrow">SHIRUBE</span>

        <h1>Lupa Kata Sandi</h1>

        <p>
            Masukkan email akunmu. Kami kirimkan tautan untuk
            membuat kata sandi baru.
        </p>

        @if (session('status'))
            <div class="admin-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="admin-form-error">
                <ul>
                    @foreach ($errors->all() as $galat)
                        <li>{{ $galat }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('sandi.kirim') }}" method="POST">

            @csrf

            <div class="admin-form-group">
                <label for="email">Email</label>

                <input type="email"
                       id="email"
                       name="email"
                       value="{{ old('email') }}"
                       placeholder="nama@email.com"
                       autocomplete="email"
                       required
                       autofocus>
            </div>

            <button type="submit" class="btn btn-primary auth-tombol">
                Kirim Tautan Pemulihan
            </button>

        </form>

        <p class="auth-alt">
            Ingat kata sandimu?
            <a href="{{ route('login') }}">Masuk di sini</a>
        </p>

        <a href="{{ route('beranda') }}" class="back-link">
            ← Kembali ke Beranda
        </a>

    </div>

</div>

@endsection
