@extends('layouts.app')

@section('title', 'Profil | SHIRUBE')

@section('content')

<div class="page">

    <section class="hero">

        <span class="hero-eyebrow">SHIRUBE · プロフィール</span>

        <h1>Profil Akun</h1>

        <p>
            Ubah nama, email, dan kata sandimu di sini.
        </p>

    </section>

    @if (session('success'))
        <div class="admin-success" style="margin-top: 24px;">
            {{ session('success') }}
        </div>
    @endif

    <!-- Kartu identitas -->
    <section class="section">

        <div class="profil-kartu">

            <div class="profil-inisial">
                {{ Str::upper(Str::substr($user->name, 0, 1)) }}
            </div>

            <div class="profil-identitas">

                <strong>{{ $user->name }}</strong>

                <span>{{ $user->email }}</span>

                <small>
                    Bergabung
                    {{ $user->created_at?->translatedFormat('j F Y') }}

                    @if ($user->is_admin)
                        · <span class="profil-lencana">Administrator</span>
                    @endif
                </small>

            </div>

            <a href="{{ route('progres') }}" class="btn btn-ghost btn-sm">
                Lihat Progres →
            </a>

        </div>

    </section>

    <!-- Ringkasan belajar -->
    <section class="section">

        <div class="stat-row">

            <div class="stat-cell">
                <strong>{{ $jumlahBab }}</strong>
                <span>Bab dikerjakan</span>
            </div>

            <div class="stat-cell">
                <strong>{{ $jumlahLatihan }}</strong>
                <span>Latihan bab</span>
            </div>

            <div class="stat-cell">
                <strong>{{ $jumlahKuis }}</strong>
                <span>Kuis dikerjakan</span>
            </div>

            <div class="stat-cell">
                <strong>{{ $nilaiTerbaik }}</strong>
                <span>Nilai tertinggi</span>
            </div>

        </div>

    </section>

    <!-- Testimoni milik sendiri -->
    <section class="section" id="testimoni">

        <div class="section-head">
            <div>
                <h2>Testimonimu</h2>

                <p>
                    Ceritamu tentang belajar di SHIRUBE.
                    Setelah ditinjau pengelola, cerita ini
                    tayang di beranda.
                </p>
            </div>
        </div>

        @if ($testimoni)

            <div class="profil-testi">

                <x-testimoni :item="$testimoni" />

                <p class="hint">
                    Status:
                    <strong>
                        {{ $testimoni->is_published
                            ? 'tayang di beranda'
                            : 'menunggu ditinjau pengelola' }}
                    </strong>
                </p>

            </div>

        @else

            <div class="prog-kosong">
                <p>
                    Kamu belum menulis testimoni. Ceritamu membantu
                    orang lain memutuskan untuk ikut belajar.
                </p>
            </div>

        @endif

        <!-- Formulir tulis atau ubah -->
        <div class="panel testi-form">

            @php
                $ratingAwal = (int) old('rating', $testimoni->rating ?? 5);
            @endphp

            <h3>{{ $testimoni ? 'Ubah Testimonimu' : 'Tulis Testimoni' }}</h3>

            <p class="hint" style="margin-bottom: 18px;">
                @if ($testimoni)
                    Perubahan akan ditinjau ulang sebelum tayang lagi.
                @else
                    Ceritamu tayang setelah ditinjau pengelola.
                @endif
            </p>

            @if ($errors->testimoni->any())
                <div class="admin-form-error">
                    <ul>
                        @foreach ($errors->testimoni->all() as $galat)
                            <li>{{ $galat }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('testimoni.store') }}" method="POST">

                @csrf

                <div class="admin-form-group">
                    <label>Seberapa membantu? *</label>

                    <div class="testi-bintang">
                        @for ($i = 5; $i >= 1; $i--)
                            <input type="radio"
                                   name="rating"
                                   id="bintang-{{ $i }}"
                                   value="{{ $i }}"
                                   @checked($ratingAwal === $i)>

                            <label for="bintang-{{ $i }}"
                                   title="{{ $i }} dari 5">★</label>
                        @endfor
                    </div>
                </div>

                <div class="admin-form-group">
                    <label for="isi">Ceritamu *</label>

                    <textarea id="isi"
                              name="isi"
                              rows="5"
                              maxlength="500"
                              placeholder="Contoh: Materinya runtut dari bab 1, dan kuis kanjinya bikin hafalan jadi cepat nempel."
                              required>{{ old('isi', $testimoni->isi ?? '') }}</textarea>

                    <p class="admin-material-note">
                        Paling banyak 500 huruf.
                    </p>
                </div>

                <button type="submit" class="btn btn-primary">
                    {{ $testimoni ? 'Simpan Perubahan' : 'Kirim Testimoni' }}
                </button>

            </form>

        </div>

    </section>

    <!-- Testimoni dari pengguna lain -->
    @if ($testimoniLain->isNotEmpty())

        <section class="section">

            <div class="section-head">
                <div>
                    <h2>Cerita Pengguna Lain</h2>

                    <p>
                        Pengalaman pembelajar lain di SHIRUBE.
                    </p>
                </div>
            </div>

            <div class="testi-kisi">
                @foreach ($testimoniLain as $item)
                    <x-testimoni :item="$item" />
                @endforeach
            </div>

        </section>

    @endif

    <div class="profil-kolom">

        <!-- Ubah data diri -->
        <section class="panel">

            <h2>Data Diri</h2>

            <p class="hint" style="margin-bottom: 18px;">
                Nama ini yang muncul di halaman progresmu.
            </p>

            @if ($errors->updateProfil->any())
                <div class="admin-form-error">
                    <ul>
                        @foreach ($errors->updateProfil->all() as $galat)
                            <li>{{ $galat }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('profil.update') }}" method="POST">

                @csrf
                @method('PATCH')

                <div class="admin-form-group">
                    <label for="name">Nama</label>

                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name', $user->name) }}"
                           maxlength="255"
                           required>
                </div>

                <div class="admin-form-group">
                    <label for="email">Email</label>

                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email', $user->email) }}"
                           maxlength="255"
                           required>
                </div>

                <button type="submit" class="btn btn-primary">
                    Simpan Perubahan
                </button>

            </form>

        </section>

        <!-- Ganti kata sandi -->
        <section class="panel">

            <h2>Kata Sandi</h2>

            <p class="hint" style="margin-bottom: 18px;">
                Setelah diganti, perangkat lain yang masih
                memakai kata sandi lama akan dikeluarkan.
            </p>

            @if ($errors->gantiSandi->any())
                <div class="admin-form-error">
                    <ul>
                        @foreach ($errors->gantiSandi->all() as $galat)
                            <li>{{ $galat }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('profil.password') }}" method="POST">

                @csrf
                @method('PUT')

                <div class="admin-form-group">
                    <label for="kata_sandi_lama">Kata Sandi Sekarang</label>

                    <input type="password"
                           id="kata_sandi_lama"
                           name="kata_sandi_lama"
                           autocomplete="current-password"
                           required>
                </div>

                <div class="admin-form-group">
                    <label for="password_baru">Kata Sandi Baru</label>

                    <input type="password"
                           id="password_baru"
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
                        Ulangi Kata Sandi Baru
                    </label>

                    <input type="password"
                           id="password_confirmation"
                           name="password_confirmation"
                           autocomplete="new-password"
                           required>
                </div>

                <button type="submit" class="btn btn-primary">
                    Ganti Kata Sandi
                </button>

            </form>

        </section>

    </div>

</div>

@endsection
