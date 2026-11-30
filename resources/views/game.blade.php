@extends('layouts.app')

@section('title', 'Cocokkan Kartu | SHIRUBE')

@section('content')

<div class="page">

    @include('partials.game-kepala', [
        'judul' => 'Cocokkan Kartu',
        'deskripsi' => 'Balik kartunya, pasangkan huruf dengan '
            . 'bacaannya. Tetap menghafal, tapi sambil main.',
    ])

    <nav class="game-mode" aria-label="Pilih bahan">
        @foreach ($daftarMode as $kode => $info)
            <a href="{{ route('game', ['jenis' => $jenis, 'mode' => $kode]) }}"
               class="game-mode-tab {{ $kode === $mode ? 'is-active' : '' }}">
                {{ $info['lambang'] }} {{ $info['nama'] }}
            </a>
        @endforeach
    </nav>

    @unless ($cukup)

        <p class="panel" style="margin-top: 20px;">
            Bahan untuk mode ini belum cukup. Pilih mode lain dulu.
        </p>

    @else

        <div class="game-papan-luar">

            <!-- Papan skor -->
            <div class="game-skor">

                <div class="game-skor-sel">
                    <span class="game-skor-label">Pasangan</span>
                    <strong>
                        <span id="game-cocok">0</span>
                        <small>/ {{ count($pasangan) }}</small>
                    </strong>
                </div>

                <div class="game-skor-sel">
                    <span class="game-skor-label">Langkah</span>
                    <strong id="game-langkah">0</strong>
                </div>

                <div class="game-skor-sel">
                    <span class="game-skor-label">Waktu</span>
                    <strong id="game-waktu">0:00</strong>
                </div>

                <div class="game-skor-sel is-rekor">
                    <span class="game-skor-label">Rekormu</span>
                    <strong id="game-rekor">—</strong>
                </div>

                <button type="button" class="btn btn-ghost btn-sm"
                        id="game-ulang">
                    Acak Ulang
                </button>

            </div>

            <p class="hint game-petunjuk" id="game-petunjuk">
                {{ $daftarMode[$mode]['keterangan'] }}. Buka dua
                kartu sekaligus.
            </p>

            <div class="game-papan" id="game-papan"></div>

            <!-- Papan selesai -->
            <div class="game-selesai" id="game-selesai" hidden>

                <h2>Selesai! 🎉</h2>

                <p id="game-hasil"></p>

                <div class="hero-aksi">
                    <button type="button" class="btn btn-primary"
                            id="game-lagi">
                        Main Lagi
                    </button>

                    <a href="{{ route('kuis') }}" class="btn btn-ghost">
                        Lanjut ke Kuis
                    </a>
                </div>

            </div>

        </div>

    @endunless

</div>

@if ($cukup)

@php
    $jsonPasangan = json_encode(
        $pasangan,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
            | JSON_HEX_APOS | JSON_HEX_QUOT
    );
@endphp

<script type="application/json" id="game-data">{!! $jsonPasangan !!}</script>

<script>
    (function () {
        const pasangan = JSON.parse(
            document.getElementById('game-data').textContent
        );

        const papan = document.getElementById('game-papan');
        const elCocok = document.getElementById('game-cocok');
        const elLangkah = document.getElementById('game-langkah');
        const elWaktu = document.getElementById('game-waktu');
        const elSelesai = document.getElementById('game-selesai');
        const elHasil = document.getElementById('game-hasil');
        const elRekor = document.getElementById('game-rekor');
        const elJudul = elSelesai.querySelector('h2');

        const KUNCI_REKOR = 'shirube.cocok.{{ $mode }}';

        let kartu = [];
        let dibuka = [];
        let cocok = 0;
        let langkah = 0;
        let mulai = null;
        let jam = null;
        let terkunci = false;

        function acak(daftar) {
            for (let i = daftar.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [daftar[i], daftar[j]] = [daftar[j], daftar[i]];
            }

            return daftar;
        }

        function tulisWaktu() {
            if (!mulai) return;

            const detik = Math.floor((Date.now() - mulai) / 1000);
            const menit = Math.floor(detik / 60);

            elWaktu.textContent =
                menit + ':' + String(detik % 60).padStart(2, '0');
        }

        function susun() {
            // Tiap pasangan jadi dua kartu: sisi depan dan artinya
            kartu = [];

            pasangan.forEach(function (p, i) {
                kartu.push({ grup: i, teks: p.depan, jepang: true });
                kartu.push({ grup: i, teks: p.belakang, jepang: false });
            });

            acak(kartu);

            papan.innerHTML = '';

            kartu.forEach(function (k, i) {

                const tombol = document.createElement('button');

                tombol.type = 'button';
                tombol.className = 'game-kartu';
                tombol.dataset.nomor = i;
                tombol.setAttribute('aria-label', 'Kartu tertutup');

                // Dua sisi supaya kartunya benar-benar berbalik
                const dalam = document.createElement('span');
                dalam.className = 'game-kartu-dalam';

                const tutup = document.createElement('span');
                tutup.className = 'game-kartu-sisi game-kartu-tutup';
                tutup.setAttribute('aria-hidden', 'true');

                const buka = document.createElement('span');
                buka.className = 'game-kartu-sisi game-kartu-buka'
                    + (k.jepang ? ' is-jepang' : '');
                buka.textContent = k.teks;

                dalam.appendChild(tutup);
                dalam.appendChild(buka);
                tombol.appendChild(dalam);
                papan.appendChild(tombol);
            });
        }

        function mulaiUlang() {
            dibuka = [];
            cocok = 0;
            langkah = 0;
            terkunci = false;
            mulai = null;

            if (jam) { clearInterval(jam); jam = null; }

            elCocok.textContent = '0';
            elLangkah.textContent = '0';
            elWaktu.textContent = '0:00';
            elSelesai.hidden = true;

            susun();
        }

        function buka(tombol) {
            const nomor = Number(tombol.dataset.nomor);

            if (terkunci) return;
            if (tombol.classList.contains('is-cocok')) return;
            if (tombol.classList.contains('is-terbuka')) return;

            if (!mulai) {
                mulai = Date.now();
                jam = setInterval(tulisWaktu, 500);
            }

            tombol.classList.add('is-terbuka');
            tombol.setAttribute('aria-label', kartu[nomor].teks);

            dibuka.push({ tombol: tombol, nomor: nomor });

            if (dibuka.length < 2) return;

            langkah++;
            elLangkah.textContent = langkah;

            const a = dibuka[0];
            const b = dibuka[1];

            if (kartu[a.nomor].grup === kartu[b.nomor].grup) {

                a.tombol.classList.add('is-cocok');
                b.tombol.classList.add('is-cocok');

                dibuka = [];
                cocok++;
                elCocok.textContent = cocok;

                if (cocok === pasangan.length) selesai();

                return;
            }

            // Dua kartu yang tidak cocok ditutup lagi sebentar
            terkunci = true;

            a.tombol.classList.add('is-salah');
            b.tombol.classList.add('is-salah');

            setTimeout(function () {
                [a, b].forEach(function (k) {
                    k.tombol.classList.remove('is-terbuka', 'is-salah');
                    k.tombol.setAttribute('aria-label', 'Kartu tertutup');
                });

                dibuka = [];
                terkunci = false;
            }, 750);
        }

        /**
         * Rekor disimpan di peramban, jadi tetap tercatat
         * walau belum punya akun.
         */
        function bacaRekor() {
            const simpan = localStorage.getItem(KUNCI_REKOR);

            return simpan ? JSON.parse(simpan) : null;
        }

        function tulisRekor() {
            const r = bacaRekor();

            elRekor.textContent = r
                ? r.langkah + ' langkah · ' + r.waktu
                : '—';
        }

        function selesai() {
            if (jam) { clearInterval(jam); jam = null; }

            tulisWaktu();

            const detik = Math.floor((Date.now() - mulai) / 1000);
            const lama = bacaRekor();

            // Rekor dinilai dari langkah dulu, waktu jadi penentu
            // kalau langkahnya sama banyak.
            const pecah = !lama
                || langkah < lama.langkah
                || (langkah === lama.langkah && detik < lama.detik);

            if (pecah) {
                localStorage.setItem(KUNCI_REKOR, JSON.stringify({
                    langkah: langkah,
                    detik: detik,
                    waktu: elWaktu.textContent,
                }));
            }

            tulisRekor();

            const sempurna = langkah === pasangan.length;

            elJudul.textContent = pecah ? 'Rekor Baru! 🎉' : 'Selesai! 🎉';

            elHasil.textContent = sempurna
                ? 'Sempurna! ' + langkah + ' langkah tanpa salah, '
                    + elWaktu.textContent + '.'
                : langkah + ' langkah dalam ' + elWaktu.textContent
                    + '. Paling sedikit mungkin ' + pasangan.length
                    + ' langkah.';

            elSelesai.hidden = false;
        }

        papan.addEventListener('click', function (e) {
            const tombol = e.target.closest('.game-kartu');

            if (tombol) buka(tombol);
        });

        document.getElementById('game-ulang')
            .addEventListener('click', mulaiUlang);

        document.getElementById('game-lagi')
            .addEventListener('click', mulaiUlang);

        tulisRekor();
        mulaiUlang();
    })();
</script>

@endif

@endsection
