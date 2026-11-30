@extends('layouts.app')

@section('title', 'Hujan Huruf | SHIRUBE')

@section('content')

<div class="page">

    @include('partials.game-kepala', [
        'judul' => 'Hujan Huruf',
        'deskripsi' => 'Pilih bacaan yang benar sebelum hurufnya '
            . 'menyentuh dasar. Salah tiga kali, permainan berakhir.',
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

        <div class="hujan-luar">

            <!-- Papan nilai -->
            <div class="hujan-skor">

                <div class="hujan-nyawa" id="hujan-nyawa"
                     aria-label="Nyawa tersisa"></div>

                <div class="hujan-nilai">
                    <span class="hujan-nilai-label">Nilai</span>
                    <strong id="hujan-nilai">0</strong>
                </div>

                <div class="hujan-nilai">
                    <span class="hujan-nilai-label">Rentetan</span>
                    <strong id="hujan-rentetan">0</strong>
                </div>

                <div class="hujan-nilai">
                    <span class="hujan-nilai-label">Rekormu</span>
                    <strong id="hujan-rekor">0</strong>
                </div>

            </div>

            <!-- Arena jatuhnya huruf -->
            <div class="hujan-arena" id="hujan-arena">

                <div class="hujan-dasar"></div>

                <div class="hujan-mulai" id="hujan-mulai">
                    <p>Siap?</p>

                    <button type="button" class="btn btn-primary"
                            id="hujan-tombol-mulai">
                        Mulai Main
                    </button>
                </div>

            </div>

            <!-- Pilihan jawaban -->
            <div class="hujan-jawab" id="hujan-jawab"></div>

            <!-- Papan selesai -->
            <div class="hujan-selesai" id="hujan-selesai" hidden>

                <h2 id="hujan-judul-selesai">Permainan Selesai</h2>

                <p id="hujan-hasil"></p>

                <div class="hero-aksi">
                    <button type="button" class="btn btn-primary"
                            id="hujan-lagi">
                        Main Lagi
                    </button>

                    <a href="{{ route('game', ['mode' => $mode]) }}"
                       class="btn btn-ghost">
                        Coba Cocokkan Kartu
                    </a>
                </div>

            </div>

        </div>

    @endunless

</div>

@if ($cukup)

@php
    $jsonButir = json_encode(
        $pasangan,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
            | JSON_HEX_APOS | JSON_HEX_QUOT
    );
@endphp

<script type="application/json" id="hujan-data">{!! $jsonButir !!}</script>

<script>
    (function () {
        const butir = JSON.parse(
            document.getElementById('hujan-data').textContent
        );

        const arena = document.getElementById('hujan-arena');
        const elJawab = document.getElementById('hujan-jawab');
        const elNyawa = document.getElementById('hujan-nyawa');
        const elNilai = document.getElementById('hujan-nilai');
        const elRentetan = document.getElementById('hujan-rentetan');
        const elRekor = document.getElementById('hujan-rekor');
        const elMulai = document.getElementById('hujan-mulai');
        const elSelesai = document.getElementById('hujan-selesai');
        const elHasil = document.getElementById('hujan-hasil');
        const elJudul = document.getElementById('hujan-judul-selesai');

        const KUNCI_REKOR = 'shirube.hujan.{{ $mode }}';
        const NYAWA_AWAL = 3;

        let nyawa = NYAWA_AWAL;
        let nilai = 0;
        let rentetan = 0;
        let rentetanTerbaik = 0;
        let soal = null;
        let elHuruf = null;
        let mulaiJatuh = 0;
        let lamaJatuh = 7000;
        let rangka = null;
        let berjalan = false;

        function rekor() {
            return Number(localStorage.getItem(KUNCI_REKOR) || 0);
        }

        function simpanRekor(angka) {
            if (angka > rekor()) {
                localStorage.setItem(KUNCI_REKOR, String(angka));
            }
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

        /**
         * Menyiapkan satu huruf baru beserta pilihan jawabannya.
         */
        function soalBaru() {
            soal = butir[Math.floor(Math.random() * butir.length)];

            // Pengecoh diambil dari butir lain yang jawabannya beda
            const pengecoh = acak(
                butir.filter(function (b) {
                    return b.belakang !== soal.belakang;
                })
            ).slice(0, 3).map(function (b) { return b.belakang; });

            const pilihan = acak([soal.belakang].concat(pengecoh));

            elJawab.innerHTML = '';

            pilihan.forEach(function (teks) {
                const tombol = document.createElement('button');

                tombol.type = 'button';
                tombol.className = 'hujan-tombol';
                tombol.textContent = teks;
                tombol.dataset.jawab = teks;

                elJawab.appendChild(tombol);
            });

            if (elHuruf) elHuruf.remove();

            elHuruf = document.createElement('div');
            elHuruf.className = 'hujan-huruf';
            elHuruf.textContent = soal.depan;
            elHuruf.style.left =
                (12 + Math.random() * 64) + '%';

            arena.appendChild(elHuruf);

            mulaiJatuh = performance.now();
        }

        function jatuh(waktu) {
            if (!berjalan) return;

            const lewat = waktu - mulaiJatuh;
            const bagian = Math.min(lewat / lamaJatuh, 1);

            // Tinggi arena dikurangi tinggi hurufnya sendiri
            const tinggi = arena.clientHeight - 72;

            elHuruf.style.transform =
                'translateY(' + (bagian * tinggi) + 'px)';

            if (bagian >= 1) {
                salah(true);
                return;
            }

            rangka = requestAnimationFrame(jatuh);
        }

        function benar(tombol) {
            nilai += 10 + rentetan * 2;
            rentetan++;
            rentetanTerbaik = Math.max(rentetanTerbaik, rentetan);

            elNilai.textContent = nilai;
            elRentetan.textContent = rentetan;

            tombol.classList.add('is-benar');
            elHuruf.classList.add('is-hilang');

            // Tiap lima jawaban benar, jatuhnya sedikit lebih cepat
            if (rentetan % 5 === 0) {
                lamaJatuh = Math.max(2600, lamaJatuh - 700);
            }

            lanjut(420);
        }

        function salah(kehabisanWaktu) {
            nyawa--;
            rentetan = 0;

            elRentetan.textContent = '0';
            gambarNyawa();

            if (elHuruf) {
                elHuruf.classList.add(
                    kehabisanWaktu ? 'is-mendarat' : 'is-salah'
                );
            }

            arena.classList.add('is-kena');

            setTimeout(function () {
                arena.classList.remove('is-kena');
            }, 320);

            if (nyawa <= 0) {
                selesai();
                return;
            }

            lanjut(620);
        }

        function lanjut(jeda) {
            berjalan = false;

            if (rangka) cancelAnimationFrame(rangka);

            setTimeout(function () {
                if (nyawa <= 0) return;

                berjalan = true;
                soalBaru();
                rangka = requestAnimationFrame(jatuh);
            }, jeda);
        }

        function selesai() {
            berjalan = false;

            if (rangka) cancelAnimationFrame(rangka);

            const rekorLama = rekor();
            const pecah = nilai > rekorLama;

            simpanRekor(nilai);
            elRekor.textContent = rekor();

            elJudul.textContent = pecah
                ? 'Rekor Baru! 🎉'
                : 'Permainan Selesai';

            elHasil.textContent = pecah
                ? 'Nilai ' + nilai + ', rentetan terpanjang '
                    + rentetanTerbaik + '. Rekor lamamu ' + rekorLama + '.'
                : 'Nilai ' + nilai + ', rentetan terpanjang '
                    + rentetanTerbaik + '. Rekormu ' + rekor() + '.';

            elSelesai.hidden = false;
            elJawab.innerHTML = '';
        }

        function mulaiMain() {
            nyawa = NYAWA_AWAL;
            nilai = 0;
            rentetan = 0;
            rentetanTerbaik = 0;
            lamaJatuh = 7000;

            elNilai.textContent = '0';
            elRentetan.textContent = '0';
            elSelesai.hidden = true;
            elMulai.hidden = true;

            gambarNyawa();

            berjalan = true;
            soalBaru();
            rangka = requestAnimationFrame(jatuh);
        }

        elJawab.addEventListener('click', function (e) {
            const tombol = e.target.closest('.hujan-tombol');

            if (!tombol || !berjalan) return;

            if (tombol.dataset.jawab === soal.belakang) {
                benar(tombol);
            } else {
                tombol.classList.add('is-salah');
                salah(false);
            }
        });

        document.getElementById('hujan-tombol-mulai')
            .addEventListener('click', mulaiMain);

        document.getElementById('hujan-lagi')
            .addEventListener('click', mulaiMain);

        gambarNyawa();
        elRekor.textContent = rekor();
    })();
</script>

@endif

@endsection
