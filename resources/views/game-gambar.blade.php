@extends('layouts.app')

@section('title', 'Tebak Gambar | SHIRUBE')

@section('content')

<div class="page">

    @include('partials.game-kepala', [
        'judul' => 'Tebak Gambar',
        'deskripsi' => 'Gambarnya muncul, pilih kata Jepangnya '
            . 'sebelum waktunya habis.',
    ])

    <nav class="game-mode" aria-label="Pilih kelompok kata">

        <a href="{{ route('game', ['jenis' => 'gambar']) }}"
           class="game-mode-tab {{ $kelompok ? '' : 'is-active' }}">
            Semua <small>{{ count($kata) }}</small>
        </a>

        @foreach ($daftarKelompok as $kode => $nama)
            <a href="{{ route('game', [
                    'jenis' => 'gambar',
                    'kelompok' => $kode,
               ]) }}"
               class="game-mode-tab {{ $kode === $kelompok ? 'is-active' : '' }}">
                {{ $nama }} <small>{{ $jumlahKelompok[$kode] }}</small>
            </a>
        @endforeach

    </nav>

    @unless ($cukup)

        <p class="panel" style="margin-top: 20px;">
            Kelompok ini belum punya cukup kata.
        </p>

    @else

        <div class="tebak-luar">

            <!-- Papan nilai -->
            <div class="hujan-skor">

                <div class="hujan-nyawa" id="tebak-nyawa"
                     aria-label="Nyawa tersisa"></div>

                <div class="hujan-nilai">
                    <span class="hujan-nilai-label">Nilai</span>
                    <strong id="tebak-nilai">0</strong>
                </div>

                <div class="hujan-nilai">
                    <span class="hujan-nilai-label">Rentetan</span>
                    <strong id="tebak-rentetan">0</strong>
                </div>

                <div class="hujan-nilai">
                    <span class="hujan-nilai-label">Rekormu</span>
                    <strong id="tebak-rekor">0</strong>
                </div>

            </div>

            <!-- Kartu gambar -->
            <div class="tebak-panggung">

                <div class="tebak-waktu">
                    <div class="tebak-waktu-isi" id="tebak-waktu"></div>
                </div>

                <div class="tebak-gambar" id="tebak-gambar">
                    <span id="tebak-emoji">🎴</span>
                </div>

                <p class="tebak-arti" id="tebak-arti"></p>

                <div class="tebak-mulai" id="tebak-mulai">
                    <p>Siap menebak?</p>

                    <button type="button" class="btn btn-primary"
                            id="tebak-tombol-mulai">
                        Mulai Main
                    </button>
                </div>

            </div>

            <!-- Pilihan kata -->
            <div class="tebak-jawab" id="tebak-jawab"></div>

            <!-- Papan selesai -->
            <div class="hujan-selesai" id="tebak-selesai" hidden>

                <h2 id="tebak-judul">Permainan Selesai</h2>

                <p id="tebak-hasil"></p>

                <div class="hero-aksi">
                    <button type="button" class="btn btn-primary"
                            id="tebak-lagi">
                        Main Lagi
                    </button>

                    <a href="{{ route('game', ['jenis' => 'hujan']) }}"
                       class="btn btn-ghost">
                        Coba Hujan Huruf
                    </a>
                </div>

            </div>

        </div>

    @endunless

</div>

@if ($cukup)

@php
    $jsonKata = json_encode(
        $kata,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
            | JSON_HEX_APOS | JSON_HEX_QUOT
    );
@endphp

<script type="application/json" id="tebak-data">{!! $jsonKata !!}</script>

<script>
    (function () {
        const semua = JSON.parse(
            document.getElementById('tebak-data').textContent
        );

        const elEmoji = document.getElementById('tebak-emoji');
        const elGambar = document.getElementById('tebak-gambar');
        const elArti = document.getElementById('tebak-arti');
        const elJawab = document.getElementById('tebak-jawab');
        const elWaktu = document.getElementById('tebak-waktu');
        const elNyawa = document.getElementById('tebak-nyawa');
        const elNilai = document.getElementById('tebak-nilai');
        const elRentetan = document.getElementById('tebak-rentetan');
        const elRekor = document.getElementById('tebak-rekor');
        const elMulai = document.getElementById('tebak-mulai');
        const elSelesai = document.getElementById('tebak-selesai');
        const elHasil = document.getElementById('tebak-hasil');
        const elJudul = document.getElementById('tebak-judul');

        const KUNCI_REKOR = 'shirube.tebak.{{ $kelompok ?? "semua" }}';
        const NYAWA_AWAL = 3;
        const WAKTU_SOAL = 9000;

        let nyawa = NYAWA_AWAL;
        let nilai = 0;
        let rentetan = 0;
        let rentetanTerbaik = 0;
        let soal = null;
        let mulaiSoal = 0;
        let rangka = null;
        let berjalan = false;

        function rekor() {
            return Number(localStorage.getItem(KUNCI_REKOR) || 0);
        }

        function gambarNyawa() {
            elNyawa.innerHTML = '';

            for (let i = 0; i < NYAWA_AWAL; i++) {
                const hati = document.createElement('span');

                hati.className = 'hujan-hati'
                    + (i < nyawa ? '' : ' is-habis');
                hati.textContent = '❤';

                elNyawa.appendChild(hati);
            }
        }

        function acak(daftar) {
            const salinan = daftar.slice();

            for (let i = salinan.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [salinan[i], salinan[j]] = [salinan[j], salinan[i]];
            }

            return salinan;
        }

        function soalBaru() {
            soal = semua[Math.floor(Math.random() * semua.length)];

            const pengecoh = acak(
                semua.filter(function (k) {
                    return k.jepang !== soal.jepang;
                })
            ).slice(0, 3);

            const pilihan = acak([soal].concat(pengecoh));

            elEmoji.textContent = soal.gambar;
            elGambar.className = 'tebak-gambar is-muncul';
            elArti.textContent = '';

            // Kelasnya dipasang ulang supaya animasinya terulang
            void elGambar.offsetWidth;

            elJawab.innerHTML = '';

            pilihan.forEach(function (k) {
                const tombol = document.createElement('button');

                tombol.type = 'button';
                tombol.className = 'tebak-tombol';
                tombol.dataset.jepang = k.jepang;

                const jp = document.createElement('strong');
                jp.textContent = k.jepang;

                const baca = document.createElement('small');
                baca.textContent = k.baca;

                tombol.appendChild(jp);
                tombol.appendChild(baca);
                elJawab.appendChild(tombol);
            });

            mulaiSoal = performance.now();
        }

        function hitungWaktu(waktu) {
            if (!berjalan) return;

            const lewat = waktu - mulaiSoal;
            const sisa = Math.max(0, 1 - lewat / WAKTU_SOAL);

            elWaktu.style.width = (sisa * 100) + '%';

            elWaktu.classList.toggle('is-mepet', sisa < 0.3);

            if (sisa <= 0) {
                salah(null);
                return;
            }

            rangka = requestAnimationFrame(hitungWaktu);
        }

        function benar(tombol) {
            // Sisa waktu ikut menambah nilai
            const sisa = Math.max(0, WAKTU_SOAL - (performance.now() - mulaiSoal));
            const bonus = Math.round(sisa / 1000);

            nilai += 10 + rentetan * 2 + bonus;
            rentetan++;
            rentetanTerbaik = Math.max(rentetanTerbaik, rentetan);

            elNilai.textContent = nilai;
            elRentetan.textContent = rentetan;

            tombol.classList.add('is-benar');
            elGambar.classList.add('is-benar');
            elArti.textContent = soal.jepang + ' · ' + soal.arti;

            lanjut(700);
        }

        function salah(tombol) {
            nyawa--;
            rentetan = 0;

            elRentetan.textContent = '0';
            gambarNyawa();

            if (tombol) tombol.classList.add('is-salah');

            elGambar.classList.add('is-salah');

            // Jawaban yang benar ikut ditunjukkan
            const kunci = elJawab.querySelector(
                '[data-jepang="' + CSS.escape(soal.jepang) + '"]'
            );

            if (kunci) kunci.classList.add('is-kunci');

            elArti.textContent = soal.jepang + ' · ' + soal.arti;

            if (nyawa <= 0) {
                selesai();
                return;
            }

            lanjut(1100);
        }

        function lanjut(jeda) {
            berjalan = false;

            if (rangka) cancelAnimationFrame(rangka);

            setTimeout(function () {
                if (nyawa <= 0) return;

                berjalan = true;
                soalBaru();
                rangka = requestAnimationFrame(hitungWaktu);
            }, jeda);
        }

        function selesai() {
            berjalan = false;

            if (rangka) cancelAnimationFrame(rangka);

            const lama = rekor();
            const pecah = nilai > lama;

            if (pecah) localStorage.setItem(KUNCI_REKOR, String(nilai));

            elRekor.textContent = rekor();

            elJudul.textContent = pecah
                ? 'Rekor Baru! 🎉'
                : 'Permainan Selesai';

            elHasil.textContent = 'Nilai ' + nilai
                + ', rentetan terpanjang ' + rentetanTerbaik
                + '. Rekormu ' + rekor() + '.';

            elSelesai.hidden = false;
            elJawab.innerHTML = '';
            elWaktu.style.width = '0%';
        }

        function mulaiMain() {
            nyawa = NYAWA_AWAL;
            nilai = 0;
            rentetan = 0;
            rentetanTerbaik = 0;

            elNilai.textContent = '0';
            elRentetan.textContent = '0';
            elSelesai.hidden = true;
            elMulai.hidden = true;

            gambarNyawa();

            berjalan = true;
            soalBaru();
            rangka = requestAnimationFrame(hitungWaktu);
        }

        elJawab.addEventListener('click', function (e) {
            const tombol = e.target.closest('.tebak-tombol');

            if (!tombol || !berjalan) return;

            if (tombol.dataset.jepang === soal.jepang) {
                benar(tombol);
            } else {
                salah(tombol);
            }
        });

        document.getElementById('tebak-tombol-mulai')
            .addEventListener('click', mulaiMain);

        document.getElementById('tebak-lagi')
            .addEventListener('click', mulaiMain);

        gambarNyawa();
        elRekor.textContent = rekor();
    })();
</script>

@endif

@endsection
