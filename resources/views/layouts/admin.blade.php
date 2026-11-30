<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Panel Admin | SHIRUBE')</title>

    <link rel="icon" type="image/png"
          href="{{ asset('images/favicon.png') }}">

    <meta name="theme-color" content="#15223d">

    @vite('resources/css/shirube.css')
</head>
<body class="badan-admin">

    <header class="adm-bar">
        <div class="adm-bar-isi">

            <a href="{{ route('admin.dashboard') }}" class="adm-logo">

                <span class="logo-mark">
                    <img src="{{ asset('images/shirube-ikon.png') }}"
                         alt="Lambang SHIRUBE">
                </span>

                <span class="adm-logo-teks">
                    SHIRUBE
                    <small>PANEL ADMIN</small>
                </span>

            </a>

            <nav class="adm-nav">

                @php
                    $rute = request()->route()?->getName() ?? '';
                @endphp

                <a href="{{ route('admin.dashboard') }}"
                   class="{{ $rute === 'admin.dashboard' ? 'is-aktif' : '' }}">
                    Dashboard
                </a>

                <a href="{{ route('admin.materials.index') }}"
                   class="{{ Str::startsWith($rute, ['admin.materials', 'admin.lessons'])
                        ? 'is-aktif' : '' }}">
                    Materi
                </a>

                <a href="{{ route('admin.kanji.index') }}"
                   class="{{ Str::startsWith($rute, 'admin.kanji') ? 'is-aktif' : '' }}">
                    Kanji
                </a>

                <a href="{{ route('admin.bank.index') }}"
                   class="{{ Str::startsWith($rute, 'admin.bank') ? 'is-aktif' : '' }}">
                    Bank Soal
                </a>

                <a href="{{ route('admin.bahan.index', 'dokkai') }}"
                   class="{{ Str::startsWith($rute, 'admin.bahan') ? 'is-aktif' : '' }}">
                    Bahan Soal
                </a>

                <a href="{{ route('admin.pustaka.index') }}"
                   class="{{ Str::startsWith($rute, 'admin.pustaka') ? 'is-aktif' : '' }}">
                    Pustaka
                </a>

                <a href="{{ route('admin.pengguna.index') }}"
                   class="{{ Str::startsWith($rute, 'admin.pengguna') ? 'is-aktif' : '' }}">
                    Pengguna
                </a>

                <a href="{{ route('admin.laporan.index') }}"
                   class="{{ Str::startsWith($rute, 'admin.laporan') ? 'is-aktif' : '' }}">
                    Laporan

                    @if ($laporanBaru = \App\Models\Report::where('status', 'baru')->count())
                        <span class="adm-lencana">{{ $laporanBaru }}</span>
                    @endif
                </a>

                <a href="{{ route('admin.testimoni.index') }}"
                   class="{{ Str::startsWith($rute, 'admin.testimoni') ? 'is-aktif' : '' }}">
                    Testimoni

                    @if ($testimoniBaru = \App\Models\Testimonial::where('is_published', false)->count())
                        <span class="adm-lencana">{{ $testimoniBaru }}</span>
                    @endif
                </a>

            </nav>

            <div class="adm-kanan">

                <span class="adm-nama">
                    {{ auth()->user()->name }}
                </span>

                <a href="{{ route('beranda') }}"
                   class="adm-tautan-situs"
                   target="_blank"
                   rel="noopener">
                    Lihat Situs ↗
                </a>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf

                    <button type="submit" class="adm-keluar">
                        Keluar
                    </button>
                </form>

            </div>

        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="adm-kaki">
        <p>
            Panel administrator SHIRUBE ·
            {{ date('Y') }}
        </p>
    </footer>

    @include('partials.cari')

</body>
</html>
