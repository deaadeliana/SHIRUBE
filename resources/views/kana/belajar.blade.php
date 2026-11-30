@extends('layouts.app')

@section('title', 'Kartu ' . $scripts[$script] . ' | SHIRUBE')

@section('content')

<div class="study-page">

    <div class="study-top">

        <a href="{{ route('kana', ['script' => $script]) }}"
           class="back-link">
            ← Tabel {{ $scripts[$script] }}
        </a>

        <div class="study-filter">

            <select class="field field-sm" id="study-script">
                @foreach ($scripts as $kode => $nama)
                    <option value="{{ $kode }}" @selected($script === $kode)>
                        {{ $nama }}
                    </option>
                @endforeach
            </select>

            <select class="field field-sm" id="study-kelompok">
                <option value="">Semua kelompok</option>

                @foreach ($namaKelompok as $kode => $nama)
                    <option value="{{ $kode }}" @selected($kelompok === $kode)>
                        {{ $nama }}
                    </option>
                @endforeach
            </select>

            <button type="button" class="btn btn-ghost btn-sm" id="study-acak">
                Acak urutan
            </button>

        </div>

    </div>

    <div class="study-meter">
        <div class="study-meter-fill" id="study-bar"></div>
    </div>

    <p class="study-count">
        <span id="study-nomor">1</span> dari {{ $kartu->count() }}
        · {{ $scripts[$script] }}
        @if ($kelompok)
            · {{ $namaKelompok[$kelompok] }}
        @endif
    </p>

    <!-- Kartu bolak-balik -->
    <div class="flashcard" id="flashcard" tabindex="0"
         role="button" aria-label="Balik kartu">

        <div class="flashcard-inner">

            <div class="flashcard-face flashcard-depan">
                <span class="flashcard-tema" id="kartu-tema"></span>
                <div class="flashcard-char" id="kartu-char"></div>
                <p class="flashcard-petunjuk">
                    Klik atau tekan spasi untuk membalik
                </p>
            </div>

            <div class="flashcard-face flashcard-belakang">
                <strong id="kartu-romaji"></strong>

                <p class="flashcard-yomi">
                    <span class="kun" id="kartu-kelompok"></span>
                </p>
            </div>

        </div>

    </div>

    <div class="study-nav">

        <button type="button" class="btn btn-ghost" id="study-prev">
            ← Sebelumnya
        </button>

        <button type="button" class="btn btn-primary" id="study-next">
            Berikutnya →
        </button>

    </div>

    <p class="hint study-hint">
        Papan ketik: <kbd>←</kbd> <kbd>→</kbd> untuk pindah kartu,
        <kbd>spasi</kbd> untuk membalik.
    </p>

    <div class="study-selesai" id="study-selesai" hidden>
        <p>Semua kartu sudah kamu lihat.</p>

        <div class="hero-aksi">
            <button type="button" class="btn btn-ghost" id="study-ulang">
                Ulangi dari awal
            </button>

            <a href="{{ route('kuis') }}" class="btn btn-primary">
                Uji dengan kuis kana →
            </a>
        </div>
    </div>

</div>

@php
    $dataKartu = $kartu->map(fn ($k) => [
        'char' => $k->character,
        'romaji' => $k->romaji,
        'kelompok' => \App\Models\Kana::KELOMPOK[$k->kelompok] ?? '',
    ])->values();

    $jsonKartu = json_encode(
        $dataKartu,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
            | JSON_HEX_APOS | JSON_HEX_QUOT
    );
@endphp

<script type="application/json" id="study-data">{!! $jsonKartu !!}</script>

<script>
    (function () {
        const asli = JSON.parse(
            document.getElementById('study-data').textContent
        );

        let kartu = asli.slice();
        let nomor = 0;

        const kad = document.getElementById('flashcard');
        const elChar = document.getElementById('kartu-char');
        const elTema = document.getElementById('kartu-tema');
        const elRomaji = document.getElementById('kartu-romaji');
        const elKelompok = document.getElementById('kartu-kelompok');
        const elNomor = document.getElementById('study-nomor');
        const elBar = document.getElementById('study-bar');
        const elSelesai = document.getElementById('study-selesai');

        function tampilkan() {
            const k = kartu[nomor];

            kad.classList.remove('is-dibalik');

            elChar.textContent = k.char;

            elTema.textContent = k.kelompok || '';
            elTema.hidden = !k.kelompok;

            elRomaji.textContent = k.romaji;
            elKelompok.textContent = k.kelompok;

            elNomor.textContent = nomor + 1;
            elBar.style.width = ((nomor + 1) / kartu.length * 100) + '%';

            elSelesai.hidden = nomor < kartu.length - 1;
        }

        function pindah(langkah) {
            const tujuan = nomor + langkah;

            if (tujuan < 0 || tujuan >= kartu.length) return;

            nomor = tujuan;
            tampilkan();
        }

        kad.addEventListener('click', function () {
            kad.classList.toggle('is-dibalik');
        });

        document.getElementById('study-prev')
            .addEventListener('click', function () { pindah(-1); });

        document.getElementById('study-next')
            .addEventListener('click', function () { pindah(1); });

        document.getElementById('study-ulang')
            .addEventListener('click', function () {
                nomor = 0;
                tampilkan();
            });

        document.getElementById('study-acak')
            .addEventListener('click', function () {
                for (let i = kartu.length - 1; i > 0; i--) {
                    const j = Math.floor(Math.random() * (i + 1));
                    [kartu[i], kartu[j]] = [kartu[j], kartu[i]];
                }

                nomor = 0;
                tampilkan();
            });

        // Mengganti aksara atau kelompok memuat ulang halaman
        function muatUlang() {
            const url = new URL(window.location.href);

            url.searchParams.set(
                'script',
                document.getElementById('study-script').value
            );

            const grup = document.getElementById('study-kelompok').value;

            if (grup) url.searchParams.set('kelompok', grup);
            else url.searchParams.delete('kelompok');

            window.location.href = url.toString();
        }

        document.getElementById('study-script')
            .addEventListener('change', muatUlang);

        document.getElementById('study-kelompok')
            .addEventListener('change', muatUlang);

        document.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight') pindah(1);
            if (e.key === 'ArrowLeft') pindah(-1);

            if (e.key === ' ' || e.code === 'Space') {
                e.preventDefault();
                kad.classList.toggle('is-dibalik');
            }
        });

        tampilkan();
    })();
</script>

@endsection
