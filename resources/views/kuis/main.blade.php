@extends('layouts.app')

@section('title', 'Kuis Berlangsung | SHIRUBE')

@section('content')

<div class="kuis-page">

    <div class="kuis-topbar">

        <div class="kuis-topbar-info">
            <span class="kuis-tag">{{ $jenisLabel }}</span>
            <small>{{ $sesi['sumber'] }} · {{ $arahLabel }}</small>
        </div>

        <div class="kuis-skor">
            <div class="kuis-skor-item">
                <strong id="kuis-benar">0</strong>
                <small>benar</small>
            </div>

            <div class="kuis-skor-item">
                <strong id="kuis-rentetan">0</strong>
                <small>rentetan</small>
            </div>

            <div class="kuis-skor-item">
                <strong id="kuis-nomor">1</strong>
                <small>/ {{ count($sesi['soal']) }}</small>
            </div>
        </div>

    </div>

    <div class="kuis-bar">
        <div class="kuis-bar-isi" id="kuis-bar"></div>
    </div>

    <div class="kuis-kartu" id="kuis-kartu">

        <p class="kuis-catatan" id="kuis-catatan"></p>

        <!-- Bahan dokkai (teks) atau choukai (rekaman) -->
        <div class="kuis-bahan" id="kuis-bahan" hidden>

            <p class="kuis-bahan-judul" id="kuis-bahan-judul"></p>

            <div class="kuis-bahan-teks" id="kuis-bahan-teks" hidden></div>

            <audio class="kuis-bahan-audio"
                   id="kuis-bahan-audio"
                   controls
                   preload="none"
                   hidden></audio>

        </div>

        <div class="kuis-soal" id="kuis-soal"></div>

        <p class="kuis-hint" id="kuis-hint"></p>

        <div class="kuis-opsi-list" id="kuis-opsi"></div>

        <div class="kuis-umpan" id="kuis-umpan"></div>

    </div>

    <div class="kuis-bawah">

        <button type="button" class="kuis-lewati" id="kuis-lewati">
            Lewati soal ini
        </button>

        <span class="admin-material-note">
            Tekan angka 1–4 di papan ketik untuk menjawab lebih cepat.
        </span>

    </div>

    <form method="POST"
          action="{{ route('kuis.selesai') }}"
          id="kuis-form"
          class="kuis-form-tersembunyi">
        @csrf
    </form>

</div>

@php
    use Illuminate\Support\Arr;

    // Hanya bagian yang perlu ditampilkan yang dikirim ke halaman.
    // Penilaian akhir tetap dihitung ulang di server.
    $dataSoal = collect($sesi['soal'])
        ->map(function ($s) {
            return [
                'prompt' => $s['prompt'],
                'hint' => $s['hint'],
                'pilihan' => $s['pilihan'],
                'kunci' => $s['kunci'],
                'catatan' => $s['catatan'],

                // Naskah rekaman sengaja tidak dikirim: kalau ikut
                // terkirim, jawaban choukai bisa dibaca dari sini.
                'bahan' => $s['bahan']
                    ? Arr::except($s['bahan'], ['naskah'])
                    : null,
            ];
        })
        ->values();

    // JSON_HEX_TAG mencegah teks soal menutup tag script
    $jsonSoal = json_encode(
        $dataSoal,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
            | JSON_HEX_APOS | JSON_HEX_QUOT
    );
@endphp

<script type="application/json" id="kuis-data">{!! $jsonSoal !!}</script>

<script>
    (function () {
        const soal = JSON.parse(
            document.getElementById('kuis-data').textContent
        );

        const elSoal = document.getElementById('kuis-soal');
        const elHint = document.getElementById('kuis-hint');
        const elCatatan = document.getElementById('kuis-catatan');
        const elBahan = document.getElementById('kuis-bahan');
        const elBahanJudul = document.getElementById('kuis-bahan-judul');
        const elBahanTeks = document.getElementById('kuis-bahan-teks');
        const elBahanAudio = document.getElementById('kuis-bahan-audio');
        const elOpsi = document.getElementById('kuis-opsi');
        const elUmpan = document.getElementById('kuis-umpan');
        const elKartu = document.getElementById('kuis-kartu');
        const elBar = document.getElementById('kuis-bar');
        const elBenar = document.getElementById('kuis-benar');
        const elRentetan = document.getElementById('kuis-rentetan');
        const elNomor = document.getElementById('kuis-nomor');
        const elLewati = document.getElementById('kuis-lewati');
        const form = document.getElementById('kuis-form');

        const jawaban = [];
        let nomor = 0;
        let benar = 0;
        let rentetan = 0;
        let terkunci = false;

        /**
         * Menampilkan bahan bacaan atau rekaman di atas soal.
         *
         * Beberapa soal sering memakai bahan yang sama, jadi
         * rekaman hanya dimuat ulang kalau sumbernya berganti.
         */
        function tampilkanBahan(bahan) {
            if (!bahan) {
                elBahan.hidden = true;
                elBahanAudio.hidden = true;
                elBahanTeks.hidden = true;

                if (elBahanAudio.src) {
                    elBahanAudio.pause();
                    elBahanAudio.removeAttribute('src');
                }

                return;
            }

            elBahan.hidden = false;
            elBahanJudul.textContent = bahan.judul || '';

            if (bahan.tipe === 'audio') {
                elBahanTeks.hidden = true;
                elBahanAudio.hidden = false;

                if (elBahanAudio.getAttribute('src') !== bahan.audio) {
                    elBahanAudio.setAttribute('src', bahan.audio);
                }
            } else {
                elBahanAudio.hidden = true;
                elBahanTeks.hidden = false;
                elBahanTeks.textContent = bahan.teks || '';
            }
        }

        function tampilkan() {
            const s = soal[nomor];

            terkunci = false;
            elKartu.classList.remove('is-benar', 'is-salah');
            elUmpan.textContent = '';
            elUmpan.className = 'kuis-umpan';

            elCatatan.textContent = s.catatan || '';

            tampilkanBahan(s.bahan);

            elSoal.textContent = s.prompt;

            // Soal pola kalimat lebih panjang, jadi hurufnya dikecilkan
            elSoal.classList.toggle('is-panjang', s.prompt.length > 24);

            elHint.textContent = s.hint ? s.hint : '';
            elHint.hidden = !s.hint;

            elNomor.textContent = nomor + 1;
            elBar.style.width = (nomor / soal.length * 100) + '%';

            elOpsi.innerHTML = '';

            s.pilihan.forEach(function (teks, i) {
                const tombol = document.createElement('button');

                tombol.type = 'button';
                tombol.className = 'kuis-jawab';
                tombol.dataset.index = i;

                const angka = document.createElement('span');
                angka.className = 'kuis-jawab-angka';
                angka.textContent = i + 1;

                const isi = document.createElement('span');
                isi.textContent = teks;

                tombol.append(angka, isi);
                tombol.addEventListener('click', function () {
                    pilih(i);
                });

                elOpsi.appendChild(tombol);
            });
        }

        function pilih(i) {
            if (terkunci) return;

            terkunci = true;

            const s = soal[nomor];
            const tepat = i === s.kunci;

            jawaban[nomor] = i;

            if (tepat) {
                benar++;
                rentetan++;
                elKartu.classList.add('is-benar');
                elUmpan.textContent = rentetan >= 3
                    ? '正解！ ' + rentetan + ' kali berturut-turut.'
                    : '正解 · Benar';
                elUmpan.className = 'kuis-umpan is-benar';
            } else {
                rentetan = 0;
                elKartu.classList.add('is-salah');
                elUmpan.textContent = '不正解 · Jawabannya '
                    + s.pilihan[s.kunci];
                elUmpan.className = 'kuis-umpan is-salah';
            }

            elBenar.textContent = benar;
            elRentetan.textContent = rentetan;

            elOpsi.querySelectorAll('.kuis-jawab').forEach(function (t) {
                const idx = Number(t.dataset.index);

                t.disabled = true;

                if (idx === s.kunci) t.classList.add('is-kunci');
                else if (idx === i) t.classList.add('is-salah');
            });

            setTimeout(lanjut, tepat ? 700 : 1600);
        }

        function lanjut() {
            nomor++;

            if (nomor >= soal.length) {
                selesai();

                return;
            }

            tampilkan();
        }

        function selesai() {
            elBar.style.width = '100%';

            soal.forEach(function (_, i) {
                if (jawaban[i] === undefined) return;

                const input = document.createElement('input');

                input.type = 'hidden';
                input.name = 'jawaban[' + i + ']';
                input.value = jawaban[i];

                form.appendChild(input);
            });

            form.submit();
        }

        elLewati.addEventListener('click', function () {
            if (terkunci) return;

            rentetan = 0;
            elRentetan.textContent = 0;
            lanjut();
        });

        document.addEventListener('keydown', function (e) {
            const angka = Number(e.key);

            if (angka >= 1 && angka <= 4) {
                const tombol = elOpsi.querySelector(
                    '.kuis-jawab[data-index="' + (angka - 1) + '"]'
                );

                if (tombol) tombol.click();
            }
        });

        tampilkan();
    })();
</script>

@endsection
