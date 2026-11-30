<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'SHIRUBE')</title>

    <link rel="icon" type="image/png"
          href="{{ asset('images/favicon.png') }}">

    <meta name="theme-color" content="#1a87f2">

    @vite('resources/css/shirube.css')
</head>
<body>

    <header class="navbar">
        <div class="container nav-content">

            <a href="{{ route('beranda') }}" class="logo">

                <span class="logo-mark">
                    <img src="{{ asset('images/shirube-ikon.png') }}"
                         alt="Lambang SHIRUBE">
                </span>

                <span class="logo-text">
                    SHIRUBE
                    <small>DISCOVER · LEARN · ACHIEVE</small>
                </span>

            </a>

            <!-- Tombol menu, hanya tampil di layar sempit -->
            <button type="button"
                    class="nav-toggle"
                    id="nav-toggle"
                    aria-expanded="false"
                    aria-controls="nav-utama"
                    aria-label="Buka menu">

                <span class="nav-garis" aria-hidden="true"></span>
                <span class="nav-garis" aria-hidden="true"></span>
                <span class="nav-garis" aria-hidden="true"></span>

            </button>

            <nav id="nav-utama" class="nav-utama">
                <a href="{{ route('beranda') }}">Beranda</a>
                <a href="{{ route('materi') }}">Materi</a>
                <a href="{{ route('kana') }}">Kana</a>
                <a href="{{ route('kanji') }}">Kanji</a>
                <a href="{{ route('kuis') }}">Kuis</a>
                <a href="{{ route('game') }}">Game</a>
                <a href="{{ route('pustaka') }}">Pustaka</a>

                @auth

                    @if (auth()->user()->is_admin)
                        <a href="{{ route('admin.dashboard') }}">
                            Admin
                        </a>
                    @endif

                    <a href="{{ route('progres') }}">Progres</a>

                    <a href="{{ route('profil') }}" class="nav-akun">
                        <span class="nav-inisial">
                            {{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}
                        </span>

                        {{ Str::before(auth()->user()->name, ' ') }}
                    </a>

                    <form action="{{ route('logout') }}"
                          method="POST"
                          class="nav-logout">
                        @csrf

                        <button type="submit">Keluar</button>
                    </form>

                @else

                    <a href="{{ route('login') }}">Masuk</a>

                    <a href="{{ route('register') }}"
                       class="nav-cta">
                        Daftar
                    </a>

                @endauth
            </nav>

        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="footer">

        @auth
            <nav class="footer-tautan">
                <a href="{{ route('laporan', [
                        'halaman' => request()->path() === '/'
                            ? 'Beranda'
                            : request()->path(),
                   ]) }}">
                    Lapor kesalahan
                </a>

                <a href="{{ route('profil') }}#testimoni">Beri testimoni</a>

                <a href="{{ route('profil') }}">Profil</a>
            </nav>
        @endauth

        <p>© {{ date('Y') }} SHIRUBE — Belajar Bahasa Jepang</p>

    </footer>

    @include('partials.cari')

    <script>
        // Buka dan tutup menu pada layar sempit
        (function () {
            const tombol = document.getElementById('nav-toggle');
            const menu = document.getElementById('nav-utama');

            if (!tombol || !menu) return;

            function tutup() {
                menu.classList.remove('is-buka');
                tombol.setAttribute('aria-expanded', 'false');
                tombol.setAttribute('aria-label', 'Buka menu');
            }

            tombol.addEventListener('click', function () {
                const buka = menu.classList.toggle('is-buka');

                tombol.setAttribute('aria-expanded', String(buka));
                tombol.setAttribute(
                    'aria-label',
                    buka ? 'Tutup menu' : 'Buka menu'
                );
            });

            // Menutup sendiri setelah salah satu tautan dipilih
            menu.addEventListener('click', function (e) {
                if (e.target.closest('a')) tutup();
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') tutup();
            });
        })();
    </script>

</body>
</html>
