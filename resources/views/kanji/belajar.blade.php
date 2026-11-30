@extends('layouts.app')

@section('title', 'Kartu Kanji | SHIRUBE')

@section('content')

<div class="study-page">

    <div class="study-top">

        <a href="{{ route('kanji', ['level' => $level]) }}"
           class="back-link">
            ← Daftar kanji
        </a>

        <div class="study-filter">

            <select class="field field-sm" id="study-kategori">
                <option value="">Semua tema</option>

                @foreach ($daftarKategori as $nama)
                    <option value="{{ $nama }}"
                            @selected($kategori === $nama)>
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
        @if ($kategori)
            · {{ $kategori }}
        @endif
    </p>

    <!-- Kartu bolak-balik -->
    <div class="flashcard" id="flashcard" tabindex="0"
         role="button" aria-label="Balik kartu">

        <div class="flashcard-inner">

            <div class="flashcard-face flashcard-depan">
                <span class="flashcard-tema" id="kartu-tema"></span>
                <div class="flashcard-char" id="kartu-char"></div>
                <p class="flashcard-petunjuk">Klik atau tekan spasi untuk membalik</p>
            </div>

            <div class="flashcard-face flashcard-belakang">
                <strong id="kartu-arti"></strong>

                <p class="flashcard-yomi">
                    <span class="kun" id="kartu-kun"></span>
                    <span class="on" id="kartu-on"></span>
                </p>

                <p class="flashcard-rei" id="kartu-rei"></p>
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
                Uji dengan kuis kanji →
            </a>
        </div>
    </div>

</div>

@php
    $dataKartu = $kartu->map(function ($k) {
        return [
            'char' => $k->character,
            'tema' => $k->category,
            'arti' => $k->meaning,
            'kun' => $k->kunyomi,
            'on' => $k->onyomi,
            'rei' => $k->example
                ? $k->example . '（' . $k->example_reading . '）'
                    . $k->example_meaning
                : null,
        ];
    })->values();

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
        const elArti = document.getElementById('kartu-arti');
        const elKun = document.getElementById('kartu-kun');
        const elOn = document.getElementById('kartu-on');
        const elRei = document.getElementById('kartu-rei');
        const elNomor = document.getElementById('study-nomor');
        const elBar = document.getElementById('study-bar');
        const elSelesai = document.getElementById('study-selesai');

        function tampilkan() {
            const k = kartu[nomor];

            kad.classList.remove('is-dibalik');

            elChar.textContent = k.char;

            elTema.textContent = k.tema || '';
            elTema.hidden = !k.tema;

            elArti.textContent = k.arti;

            elKun.textContent = k.kun || '';
            elKun.hidden = !k.kun;

            elOn.textContent = k.on || '';
            elOn.hidden = !k.on;

            elRei.textContent = k.rei || '';
            elRei.hidden = !k.rei;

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

        // Mengganti tema langsung memuat ulang halaman
        document.getElementById('study-kategori')
            .addEventListener('change', function () {
                const url = new URL(window.location.href);

                url.searchParams.set('level', '{{ $level }}');

                if (this.value) url.searchParams.set('kategori', this.value);
                else url.searchParams.delete('kategori');

                window.location.href = url.toString();
            });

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
